package nro.protocol.handlers;

import java.io.IOException;
import nro.models.player.Player;
import nro.protocol.router.PacketRouter;
import nro.services.Service;
import nro.services.SkillService;
import nro.services.func.TransactionService;

/**
 * Handler điều phối các gói tin chiến đấu, chọn chiêu và phím tắt kỹ năng:
 * - Cmd -45: Tung kỹ năng (UseSkill)
 * - Cmd 54: Đánh quái thường (AttackMob)
 * - Cmd -60: Đánh người chơi khác (AttackPlayer)
 * - Cmd 34: Chọn kỹ năng hoạt động (SelectSkill)
 * - Cmd -113: Gán phím tắt kỹ năng (SkillShortcut)
 */
public final class CombatPacketHandlers {

    private CombatPacketHandlers() {
    }

    public static void register(PacketRouter router) {
        // Cmd -45: Tung kỹ năng
        router.register((byte) -45, true, (session, msg) -> {
            Player player = session.player;
            if (player == null) {
                return;
            }
            if (TransactionService.gI().check(player)) {
                Service.gI().sendThongBao(player, "Không thể thực hiện");
                return;
            }
            byte status = msg.reader().readByte();
            SkillService.gI().useSkill(player, null, null, status, msg);
        });

        // Cmd 54: Đánh quái
        router.register((byte) 54, true, (session, msg) -> {
            Player player = session.player;
            if (player == null) {
                return;
            }
            int mobId = msg.reader().readByte();
            int masterId = -1;
            boolean isMobMe = mobId == -1;
            if (isMobMe) {
                masterId = msg.reader().readInt();
            }
            Service.gI().attackMob(player, mobId, isMobMe, masterId);
        });

        // Cmd -60: Đánh người chơi khác
        router.register((byte) -60, true, (session, msg) -> {
            Player player = session.player;
            if (player != null) {
                int targetPlayerId = msg.reader().readInt();
                Service.gI().attackPlayer(player, targetPlayerId);
            }
        });

        // Cmd 34: Chọn kỹ năng
        router.register((byte) 34, true, (session, msg) -> {
            Player player = session.player;
            if (player != null) {
                int selectSkill = msg.reader().readShort();
                SkillService.gI().selectSkill(player, selectSkill);
            }
        });

        // Cmd -113: Cập nhật phím tắt kỹ năng
        router.register((byte) -113, true, (session, msg) -> {
            Player player = session.player;
            if (player != null && player.playerSkill != null) {
                for (int i = 0; i < 10; i++) {
                    try {
                        player.playerSkill.skillShortCut[i] = msg.reader().readByte();
                    } catch (IOException e) {
                        player.playerSkill.skillShortCut[i] = -1;
                    }
                }
                player.playerSkill.sendSkillShortCut();
            }
        });

        // Cmd 67 & -4: Đánh chiêu trúng cùng lúc cả quái và người chơi
        router.register((byte) 67, true, (session, msg) -> handleAttackMobAndPlayer(session.player, msg));
        router.register((byte) -4, true, (session, msg) -> handleAttackMobAndPlayer(session.player, msg));
    }

    private static void handleAttackMobAndPlayer(Player player, nro.network.Message msg) throws IOException {
        if (player == null) {
            return;
        }
        int mobSize = msg.reader().readByte();
        for (int i = 0; i < mobSize; i++) {
            int mobId = msg.reader().readByte();
            Service.gI().attackMob(player, mobId, false, -1);
        }
        while (msg.reader().available() >= 4) {
            int targetPlayerId = msg.reader().readInt();
            if (targetPlayerId != -1) {
                Service.gI().attackPlayer(player, targetPlayerId);
            }
        }
    }
}
