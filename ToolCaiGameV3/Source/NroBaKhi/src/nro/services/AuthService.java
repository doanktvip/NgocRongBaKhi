package nro.services;

import java.sql.Timestamp;
import nro.data.DataGame;
import nro.data.LocalManager;
import nro.data.LocalResultSet;
import nro.models.player.Player;
import nro.models.player.system.AntiLogin;
import nro.network.MySession;
import nro.repositories.PlayerRepository;
import nro.repositories.PlayerSaveQueue;
import nro.server.Client;
import nro.server.Controller;
import nro.server.Manager;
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

        LocalResultSet rs = null;
        try {
            String accountSql = "SELECT id, username, password, email, create_time, update_time, ban, is_admin, "
                    + "last_time_login, last_time_logout, ip_address, active, thoi_vang, server_login, "
                    + "vnd, tongnap, token, xsrf_token, newpass FROM account WHERE username = ? AND password = ?";
            rs = LocalManager.executeQuery(accountSql, session.uu, session.pp);

            if (!rs.first()) {
                Service.gI().sendThongBaoOK(session, "Thông tin tài khoản hoặc mật khẩu không chính xác");
                Service.gI().sendLoginFail(session, false);
                al.wrong();
                return false;
            }

            session.userId = rs.getInt("id");
            session.isAdmin = rs.getBoolean("is_admin");
            Timestamp logoutTs = rs.getTimestamp("last_time_logout");
            session.lastTimeLogout = (logoutTs != null) ? logoutTs.getTime() : 0L;
            session.actived = rs.getBoolean("active");
            session.goldBar = rs.getInt("thoi_vang");
            session.luotquay = 0;
            session.gold = 0L;
            session.eventPoint = 0;
            session.bdPlayer = 0.0;
            session.vip = 0;
            session.vnd = rs.getInt("vnd");
            session.tongnap = rs.getInt("tongnap");

            Timestamp loginTs = rs.getTimestamp("last_time_login");
            long lastTimeLogin = (loginTs != null) ? loginTs.getTime() : 0L;
            int secondsPass1 = (int) ((System.currentTimeMillis() - lastTimeLogin) / 1000);
            long lastTimeLogout = session.lastTimeLogout;
            int secondsPass = (int) ((System.currentTimeMillis() - lastTimeLogout) / 1000);
            Timestamp createTs = rs.getTimestamp("create_time");
            long createTime = (createTs != null) ? createTs.getTime() : System.currentTimeMillis();
            int deltaTime = (int) ((System.currentTimeMillis() - createTime) / 1000);

            // Chờ flush tiến trình async save nếu nhân vật này vừa logout xong tái login ngay
            PlayerSaveQueue.gI().flush(session.userId);

            if (rs.getBoolean("ban")) {
                Service.gI().sendThongBaoOK(session, "Tài khoản này đang bị khóa. Liên hệ Admin để biết thêm thông tin");
                return false;
            } else if (secondsPass1 < Manager.SECOND_WAIT_LOGIN) {
                if (secondsPass < secondsPass1) {
                    Service.gI().sendWaitToLogin(session, Manager.SECOND_WAIT_LOGIN - secondsPass);
                    return false;
                }
                Service.gI().sendWaitToLogin(session, Manager.SECOND_WAIT_LOGIN - secondsPass1);
                return false;
            }

            Player plInGame = Client.gI().getPlayerByUser(session.userId);
            if (plInGame != null) {
                Client.gI().kickSession(plInGame.getSession());
            }

            if (secondsPass < Manager.SECOND_WAIT_LOGIN) {
                Service.gI().sendWaitToLogin(session, Manager.SECOND_WAIT_LOGIN - secondsPass);
                return false;
            }

            // Nạp nhân vật từ kho lưu trữ
            Player player = PlayerRepository.loadByAccountId(session.userId);
            if (player == null) {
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

            LocalManager.executeUpdate("UPDATE account SET last_time_login = ?, ip_address = ? WHERE id = ?",
                    new Timestamp(System.currentTimeMillis()), session.ipAddress, session.userId);

            PlayerService.gI().dailyLogin(player);

            // Khởi tạo trạng thái nhân vật vào thế giới game
            DataGame.sendSmallVersion(session);
            DataGame.sendBgItemVersion(session);

            session.timeWait = 0;
            session.joinedGame = true;
            player.nPoint.calPoint();
            player.nPoint.setHp(player.nPoint.hp);
            player.nPoint.setMp(player.nPoint.mp);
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
        } catch (Exception e) {
            Logger.error("Lỗi đăng nhập tài khoản: " + session.uu);
            Logger.logException(AuthService.class, e);
            return false;
        } finally {
            if (rs != null) {
                rs.dispose();
            }
        }
    }
}
