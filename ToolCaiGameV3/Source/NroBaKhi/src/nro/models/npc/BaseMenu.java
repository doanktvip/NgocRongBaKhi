package nro.models.npc;

import nro.models.player.Player;
import nro.protocol.presenter.NpcPresenter;

public class BaseMenu {

    public int npcId;

    public String npcSay;

    public String[] menuSelect;

    public void openMenu(Player player) {
        NpcPresenter.gI().openMenu(player, npcId, -1, npcSay, menuSelect);
    }
}
