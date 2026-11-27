package nro.protocol.handlers;

import nro.models.player.Player;
import nro.protocol.router.PacketRouter;
import nro.server.Command;
import nro.services.ChatGlobalService;
import nro.services.ClanService;
import nro.services.ConsignShopService;
import nro.services.FriendAndEnemyService;
import nro.services.Service;
import nro.services.func.TransactionService;
import nro.systems.matches.PVPService;

/**
 * Handler điều phối các gói tin giao tiếp, bang hội, bạn bè, giao dịch và ký gửi:
 * - Cmd -86: Giao dịch người chơi (Trade)
 * - Cmd -100: Siêu thị ký gửi (ConsignShop)
 * - Cmd -71: Chat kênh thế giới (ChatGlobal)
 * - Cmd -72: Chat riêng người chơi (ChatPrivate)
 * - Cmd 44: Chat thường / Admin command (ChatWorld)
 * - Cmd -80: Quản lý danh sách bạn bè (Friends)
 * - Cmd -99: Quản lý danh sách kẻ thù (Enemies)
 * - Cmd 18: Dịch chuyển Yardrat tới bạn bè (YardratTeleport)
 * - Cmd -59: Thách đấu PvP (PVPChallenge)
 * - Cmd -46..-57: Nghiệp vụ Bang hội (Clan)
 */
public final class SocialPacketHandlers {

    private SocialPacketHandlers() {
    }

    public static void register(PacketRouter router) {
        // Cmd -86: Giao dịch 2 người chơi
        router.register((byte) -86, true, (session, msg) -> {
            Player player = session.player;
            if (player != null) {
                TransactionService.gI().controller(player, msg);
            }
        });

        // Cmd -100: Ký gửi
        router.register((byte) -100, true, (session, msg) -> {
            Player player = session.player;
            if (player == null) {
                return;
            }
            if (TransactionService.gI().check(player)) {
                Service.gI().sendThongBao(player, "Không thể thực hiện");
                return;
            }
            if (player.protection != null && player.protection.isLocked()) {
                Service.gI().sendThongBao(player, "Chức năng bảo vệ đã được bật. Bạn vui lòng kiểm tra lại");
                return;
            }
            byte action = msg.reader().readByte();
            switch (action) {
                case 0:
                    short idItem = msg.reader().readShort();
                    byte moneyType = msg.reader().readByte();
                    int money = msg.reader().readInt();
                    int quantity;
                    if (player.getSession() != null && player.getSession().version >= 220) {
                        quantity = msg.reader().readInt();
                    } else {
                        quantity = msg.reader().readByte();
                    }
                    if (quantity > 0) {
                        ConsignShopService.gI().KiGui(player, idItem, money, moneyType, quantity);
                    }
                    break;
                case 1:
                case 2:
                    idItem = msg.reader().readShort();
                    ConsignShopService.gI().claimOrDel(player, action, idItem);
                    break;
                case 3:
                    idItem = msg.reader().readShort();
                    msg.reader().readByte();
                    msg.reader().readInt();
                    ConsignShopService.gI().buyItem(player, idItem);
                    break;
                case 4:
                    moneyType = msg.reader().readByte();
                    money = msg.reader().readByte();
                    ConsignShopService.gI().openShopKyGui(player, moneyType, money);
                    break;
                case 5:
                    idItem = msg.reader().readShort();
                    ConsignShopService.gI().upItemToTop(player, idItem);
                    break;
                default:
                    Service.gI().sendThongBao(player, "Không thể thực hiện");
                    break;
            }
        });

        // Cmd -71: Chat thế giới
        router.register((byte) -71, true, (session, msg) -> {
            Player player = session.player;
            if (player == null) {
                return;
            }
            if (TransactionService.gI().check(player)) {
                Service.gI().sendThongBao(player, "Không thể thực hiện");
                return;
            }
            ChatGlobalService.gI().chat(player, msg.reader().readUTF());
        });

        // Cmd -72: Chat riêng
        router.register((byte) -72, true, (session, msg) -> {
            Player player = session.player;
            if (player != null) {
                FriendAndEnemyService.gI().chatPrivate(player, msg);
            }
        });

        // Cmd 44: Chat map / lệnh Admin
        router.register((byte) 44, true, (session, msg) -> {
            Player player = session.player;
            if (player == null) {
                return;
            }
            if (TransactionService.gI().check(player)) {
                Service.gI().sendThongBao(player, "Không thể thực hiện");
                return;
            }
            Command.gI().chat(player, msg.reader().readUTF());
        });

        // Cmd -80: Bạn bè
        router.register((byte) -80, true, (session, msg) -> {
            Player player = session.player;
            if (player != null) {
                FriendAndEnemyService.gI().controllerFriend(player, msg);
            }
        });

        // Cmd -99: Kẻ thù
        router.register((byte) -99, true, (session, msg) -> {
            Player player = session.player;
            if (player != null) {
                FriendAndEnemyService.gI().controllerEnemy(player, msg);
            }
        });

        // Cmd 18: Dịch chuyển Yardrat tới bạn bè
        router.register((byte) 18, true, (session, msg) -> {
            Player player = session.player;
            if (player != null) {
                player.changeMapVIP = true;
                FriendAndEnemyService.gI().goToPlayerWithYardrat(player, msg);
            }
        });

        // Cmd -59: Thách đấu
        router.register((byte) -59, true, (session, msg) -> {
            Player player = session.player;
            if (player == null) {
                return;
            }
            if (player.protection != null && player.protection.isLocked()) {
                Service.gI().sendThongBao(player, "Chức năng bảo vệ đã được bật. Bạn vui lòng kiểm tra lại");
                return;
            }
            PVPService.gI().controllerThachDau(player, msg);
        });

        // Nhóm mã lệnh Bang hội (Clan)
        router.register((byte) -46, true, (session, msg) -> ClanService.gI().getClan(session.player, msg));
        router.register((byte) -51, true, (session, msg) -> ClanService.gI().clanMessage(session.player, msg));
        router.register((byte) -54, true, (session, msg) -> ClanService.gI().clanDonate(session.player, msg));
        router.register((byte) -49, true, (session, msg) -> ClanService.gI().joinClan(session.player, msg));
        router.register((byte) -50, true, (session, msg) -> ClanService.gI().sendListMemberClan(session.player, msg.reader().readInt()));
        router.register((byte) -56, true, (session, msg) -> ClanService.gI().clanRemote(session.player, msg));
        router.register((byte) -47, true, (session, msg) -> ClanService.gI().sendListClan(session.player, msg.reader().readUTF()));
        router.register((byte) -55, true, (session, msg) -> ClanService.gI().showMenuLeaveClan(session.player));
        router.register((byte) -57, true, (session, msg) -> ClanService.gI().clanInvite(session.player, msg));
    }
}
