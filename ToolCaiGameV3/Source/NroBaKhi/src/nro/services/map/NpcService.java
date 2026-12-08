package nro.services.map;

import nro.consts.ConstNpc;
import nro.models.item.Item;
import nro.models.npc.Npc;
import nro.models.npc.NpcFactory;
import nro.models.player.Player;
import nro.protocol.presenter.NpcPresenter;
import nro.server.Manager;
import nro.models.player.IDMark;
import nro.services.ItemService;
import nro.services.ItemTimeService;
import nro.services.Service;
import nro.services.InventoryService;
import nro.services.shenron.SummonDragon;
import nro.utils.Logger;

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
        createMenu(player, indexMenu, ConstNpc.RONG_THIENG, 0, npcSay, menuSelect);
    }

    public void createMenuConMeo(Player player, int indexMenu, int avatar, String npcSay, String... menuSelect) {
        createMenu(player, indexMenu, ConstNpc.CON_MEO, avatar, npcSay, menuSelect);
    }

    public void createMenuConMeo(Player player, int indexMenu, int avatar, String npcSay, String[] menuSelect, Object object) {
        NpcFactory.PLAYERID_OBJECT.put(player.id, object);
        createMenuConMeo(player, indexMenu, avatar, npcSay, menuSelect);
    }

    private void createMenu(Player player, int indexMenu, byte npcTempId, int avatar, String npcSay, String... menuSelect) {
        if (player == null || !player.isPl()) {
            return;
        }
        if (player.idMark == null) {
            player.idMark = new IDMark();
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
}
