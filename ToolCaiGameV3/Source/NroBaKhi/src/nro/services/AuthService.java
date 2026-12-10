package nro.services;

import nro.data.DataGame;
import nro.models.player.Player;
import nro.models.player.system.AntiLogin;
import nro.network.MySession;
import nro.repositories.AccountRepository;
import nro.repositories.AccountRepository.AccountRecord;
import nro.repositories.PlayerRepository;
import nro.repositories.PlayerSaveQueue;
import nro.server.Client;
import nro.server.Controller;
import nro.server.Manager;
import nro.services.map.MapService;
import nro.shared.concurrency.PlayerLockManager;
import nro.utils.Logger;
import nro.utils.TimeUtil;
import nro.utils.Util;

/**
 * Service chuyên trách toàn bộ vòng đời xác thực & khởi tạo phiên đăng nhập (AuthService).
 * Tách biệt hoàn toàn luồng nghiệp vụ mạng và phiên ra khỏi PlayerRepository.
 */
public final class AuthService {

    private static final AuthService INSTANCE = new AuthService();

    private AuthService() {
    }

    public static AuthService gI() {
        return INSTANCE;
    }

    /**
     * Xử lý đăng nhập tài khoản và khởi tạo nhân vật vào thế giới game.
     */
    public boolean login(MySession session, String username, String password, AntiLogin al) {
        if (session == null) {
            return false;
        }
        if (!session.isAdmin && Client.gI().getPlayers().size() >= Manager.MAX_PLAYER) {
            Service.gI().sendThongBaoOK(session, "Máy chủ hiện đang quá tải, cư dân vui lòng di chuyển sang máy chủ khác.");
            return false;
        }
        if (session.player != null) {
            return false;
        }

        long st = System.currentTimeMillis();
        session.uu = username;
        session.pp = password;

        try {
            AccountRecord acc = AccountRepository.gI().findByCredentials(session.uu, session.pp);
            if (acc == null) {
                Service.gI().sendThongBaoOK(session, "Thông tin tài khoản hoặc mật khẩu không chính xác");
                Service.gI().sendLoginFail(session, false);
                al.wrong();
                return false;
            }

            session.userId = acc.id();
            session.isAdmin = acc.isAdmin();
            session.pinHash = acc.pinHash();
            session.pinUnlocked = !acc.isAdmin() && acc.pinUnlocked();
            session.lastTimeLogout = acc.lastTimeLogout();
            session.actived = acc.active();
            session.goldBar = acc.hongNgoc();
            session.luotquay = 0;
            session.gold = 0L;
            session.eventPoint = 0;
            session.bdPlayer = 0.0;
            session.vip = 0;
            session.vnd = acc.vnd();
            session.tongnap = acc.tongnap();

            long lastTimeLogin = acc.lastTimeLogin();
            int secondsPass1 = (int) ((System.currentTimeMillis() - lastTimeLogin) / 1000);
            long lastTimeLogout = session.lastTimeLogout;
            int secondsPass = (int) ((System.currentTimeMillis() - lastTimeLogout) / 1000);
            long createTime = acc.createTime();
            int deltaTime = (int) ((System.currentTimeMillis() - createTime) / 1000);
            boolean isBanned = acc.banned();

            return PlayerLockManager.gI().withAccountLock(session.userId, () -> {
                if (isBanned) {
                    Service.gI().sendThongBaoOK(session, "Tài khoản này đang bị khóa. Liên hệ Admin để biết thêm thông tin");
                    return false;
                } else if (acc.serverLogin() > 0 && acc.serverLogin() != Manager.SERVER) {
                    Service.gI().sendThongBaoOK(session, "Tài khoản đang online tại Server " + acc.serverLogin() + ". Vui lòng thoát game trước khi chuyển server!");
                    return false;
                } else if (secondsPass1 < Manager.SECOND_WAIT_LOGIN) {
                    if (secondsPass < secondsPass1) {
                        Service.gI().sendWaitToLogin(session, Manager.SECOND_WAIT_LOGIN - secondsPass);
                        return false;
                    }
                    Service.gI().sendWaitToLogin(session, Manager.SECOND_WAIT_LOGIN - secondsPass1);
                    return false;
                }

                // Đá phiên đang online (nếu có) trước khi flush hàng đợi lưu DB
                Player plInGame = Client.gI().getPlayerByUser(session.userId);
                if (plInGame != null) {
                    Client.gI().kickSession(plInGame.getSession());
                }

                // Chờ flush tiến trình async save sau khi kick và trước khi loadByAccountId
                PlayerSaveQueue.gI().flush(session.userId);

                if (secondsPass < Manager.SECOND_WAIT_LOGIN) {
                    Service.gI().sendWaitToLogin(session, Manager.SECOND_WAIT_LOGIN - secondsPass);
                    return false;
                }

                // Nạp nhân vật từ kho lưu trữ sau khi flush hoàn tất
                Player player = PlayerRepository.loadByAccountId(session.userId);
                if (player == null) {
                    DataGame.sendSmallVersion(session);
                    DataGame.sendBgItemVersion(session);
                    DataGame.sendVersionGame(session);
                    DataGame.sendDataItemBG(session);
                    Service.gI().switchToCreateChar(session);
                    al.reset();
                    return true;
                }

                player.isPlayer = true;
                player.deltaTime = deltaTime;
                player.point_sukien = 0;
                player.point_sukien1 = 0;
                player.point_sukien2 = 0;
                player.thachdauwhis = 0;
                player.point_maydam = 0;
                player.total_damage_maydam = 0L;
                player.isNewMember = !Util.isTimeDifferenceGreaterThanNDays(createTime, 35);

                AccountRepository.gI().updateLastTimeLogin(session.userId, session.ipAddress, Manager.SERVER);

                PlayerService.gI().dailyLogin(player);

                // Khởi tạo trạng thái nhân vật vào thế giới game
                DataGame.sendSmallVersion(session);
                DataGame.sendBgItemVersion(session);

                session.timeWait = 0;
                session.joinedGame = true;
                player.nPoint.calPoint();
                player.nPoint.setHp(player.nPoint.hp);
                player.nPoint.setMp(player.nPoint.mp);
                if (player.zone == null) {
                    player.zone = MapService.gI().getMapCanJoin(player, player.location.mapId, -1);
                }
                player.zone.addPlayer(player);
                if (player.pet != null) {
                    player.pet.nPoint.calPoint();
                    player.pet.nPoint.setHp(player.pet.nPoint.hp);
                    player.pet.nPoint.setMp(player.pet.nPoint.mp);
                }

                player.setSession(session);
                Client.gI().put(player);
                session.player = player;
                DataGame.sendVersionGame(session);
                DataGame.sendDataItemBG(session);
                Controller.gI().sendInfo(session);
                Logger.warning("[" + TimeUtil.getCurrHour() + ":" + TimeUtil.getCurrMin() + "] - Player Login: " + player.name + ": " + (System.currentTimeMillis() - st) + " ms\n");

                if (player.notify != null && !player.notify.equals("null") && !player.notify.isEmpty()) {
                    Service.gI().sendThongBaoOK(player, player.notify);
                }

                al.reset();
                return true;
            });
        } catch (Exception e) {
            Logger.error("Lỗi đăng nhập tài khoản: " + session.uu);
            Logger.logException(AuthService.class, e);
            return false;
        }
    }
}
