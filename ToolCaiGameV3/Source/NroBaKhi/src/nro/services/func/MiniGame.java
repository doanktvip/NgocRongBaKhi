package nro.services.func;

import nro.systems.minigame.ConSoMayManGem;
import nro.systems.minigame.ConSoMayManGold;

/**
 *
 * @author By Mr Blue
 */
public class MiniGame {

    public final ConSoMayManGold MiniGame_S1_Gold;
    public final ConSoMayManGem MiniGame_S1_Gem;

    private MiniGame() {
        MiniGame_S1_Gold = ConSoMayManGold.gI();
        MiniGame_S1_Gem = ConSoMayManGem.gI();
    }

    private static class Holder {
        private static final MiniGame INSTANCE = new MiniGame();
    }

    public static MiniGame gI() {
        return Holder.INSTANCE;
    }
}
