package nro.protocol.handlers;

import java.io.IOException;
import nro.consts.ConstNpc;
import nro.models.player.Player;
import nro.network.Message;
import nro.network.MySession;
import nro.protocol.router.PacketRouter;
import nro.server.MenuController;
import nro.services.Service;
import nro.services.map.NpcManager;

/**
 * Handles NPC and Menu related packets:
 * cmd 32: Do select menu
 * cmd 33: Open NPC menu
 * cmd 22: Confirm pea tree menu
 * cmd -79: Open player interactive menu
 *
 * @author By Antigravity
 */
public final class NpcPacketHandlers {

    private NpcPacketHandlers() {
    }

    public static void register(PacketRouter router) {
        // cmd 32: Select menu option
        router.register((byte) 32, true, (MySession session, Message msg) -> {
            Player player = session.player;
            try {
                int npcId = msg.reader().readShort();
                int select = msg.reader().readByte();
                MenuController.gI().doSelectMenu(player, npcId, select);
            } catch (IOException e) {
            }
        });

        // cmd 33: Open NPC menu
        router.register((byte) 33, true, (MySession session, Message msg) -> {
            Player player = session.player;
            try {
                int npcId = msg.reader().readShort();
                MenuController.gI().openMenuNPC(session, npcId, player);
            } catch (IOException e) {
            }
        });

        // cmd 22: Dau than confirm menu
        router.register((byte) 22, true, (MySession session, Message msg) -> {
            Player player = session.player;
            try {
                msg.reader().readByte();
                NpcManager.getNpc(ConstNpc.DAU_THAN).confirmMenu(player, msg.reader().readByte());
            } catch (IOException e) {
            }
        });

        // cmd -79: Player menu
        router.register((byte) -79, true, (MySession session, Message msg) -> {
            Player player = session.player;
            try {
                Service.gI().getPlayerMenu(player, msg.reader().readInt());
            } catch (IOException e) {
            }
        });
    }
}
