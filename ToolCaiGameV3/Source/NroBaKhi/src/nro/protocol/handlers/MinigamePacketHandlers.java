package nro.protocol.handlers;

import nro.models.player.Player;
import nro.protocol.router.PacketRouter;
import nro.services.IntrinsicService;
import nro.services.func.Input;
import nro.services.func.LuckyRound;

/**
 * Handler điều phối các gói tin mini-game và tiện ích người chơi:
 * - Cmd -127: Vòng quay may mắn (LuckyRound)
 * - Cmd -125: Nhập dữ liệu (Input)
 * - Cmd 112: Nội tại (Intrinsic)
 * - Cmd -34: Cây đậu thần (MagicTree)
 */
public final class MinigamePacketHandlers {

    private MinigamePacketHandlers() {
    }

    public static void register(PacketRouter router) {
        // Vòng quay may mắn
        router.register((byte) -127, true, (session, msg) -> {
            Player player = session.player;
            if (player != null) {
                LuckyRound.gI().readOpenBall(player, msg);
            }
        });

        // Nhập liệu dialog
        router.register((byte) -125, true, (session, msg) -> {
            Player player = session.player;
            if (player != null) {
                Input.gI().doInput(player, msg);
            }
        });

        // Mở menu nội tại
        router.register((byte) 112, true, (session, msg) -> {
            Player player = session.player;
            if (player != null) {
                IntrinsicService.gI().showMenu(player);
            }
        });

        // Cây đậu thần
        router.register((byte) -34, true, (session, msg) -> {
            Player player = session.player;
            if (player != null && player.magicTree != null) {
                byte action = msg.reader().readByte();
                switch (action) {
                    case 1 -> player.magicTree.openMenuTree();
                    case 2 -> player.magicTree.loadMagicTree();
                }
            }
        });
    }
}
