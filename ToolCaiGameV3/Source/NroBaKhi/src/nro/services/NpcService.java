package nro.services;

import nro.consts.ConstNpc;
import nro.models.npc.Npc;
import nro.models.npc.NpcFactory;
import nro.models.player.Player;
import nro.protocol.presenter.NpcPresenter;
import nro.server.Manager;

/**
 *
 * @author By Mr Blue
 * 
 */

public class NpcService {

    private NpcService() {
    }

    private static final class Holder {
        private static final NpcService INSTANCE = new NpcService();
    }

    public static NpcService gI() {
        return Holder.INSTANCE;
    }

    public void createMenuRongThieng(Player player, int indexMenu, String npcSay, String... menuSelect) {
        createMenu(player, indexMenu, ConstNpc.RONG_THIENG, -1, npcSay, menuSelect);
    }

    public void createMenuConMeo(Player player, int indexMenu, int avatar, String npcSay, String... menuSelect) {
        createMenu(player, indexMenu, ConstNpc.CON_MEO, avatar, npcSay, menuSelect);
    }

    public void createMenuConMeo(Player player, int indexMenu, int avatar, String npcSay, String[] menuSelect, Object object) {
        NpcFactory.PLAYERID_OBJECT.put(player.id, object);
        createMenuConMeo(player, indexMenu, avatar, npcSay, menuSelect);
    }

    private void createMenu(Player player, int indexMenu, byte npcTempId, int avatar, String npcSay, String... menuSelect) {
        if (player == null || !player.isPl() || player.idMark == null) {
            return;
        }
        NpcPresenter.gI().openMenu(player, npcTempId, indexMenu, avatar, npcSay, menuSelect);
    }

    public void createTutorial(Player player, int avatar, String npcSay) {
        NpcPresenter.gI().sendTutorial(player, ConstNpc.CON_MEO, avatar, npcSay);
    }

    public void createTutorial(Player player, int tempId, int avatar, String npcSay) {
        NpcPresenter.gI().sendTutorial(player, tempId, avatar, npcSay);
    }

    public int getAvatar(int npcId) {
        for (Npc npc : Manager.NPCS) {
            if (npc.tempId == npcId) {
                return npc.avartar;
            }
        }
        return 1139;
    }
    
    public void createBigMessage(Player player, int avatar, String npcSay, byte type, String select, String confirn) {
        NpcPresenter.gI().sendBigMessage(player, avatar, npcSay, type, select, confirn);
    }
}
