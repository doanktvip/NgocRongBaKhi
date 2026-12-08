package nro.services;

import nro.models.player.system.Template.FlagBag;
import java.util.List;
import nro.models.player.Player;
import nro.protocol.presenter.PlayerAppearancePresenter;
import nro.server.Manager;
import java.util.ArrayList;
import nro.utils.Logger;

/**
 *
 * @author By Mr Blue
 * 
 */

public class FlagBagService {

    private final List<FlagBag> flagClan = new ArrayList<>();
    private FlagBagService() {
    }

    private static final class Holder {
        private static final FlagBagService INSTANCE = new FlagBagService();
    }

    public static FlagBagService gI() {
        return Holder.INSTANCE;
    }

    public void sendIconFlagChoose(Player player, int id) {
        PlayerAppearancePresenter.gI().sendIconFlagChoose(player, getFlagBag(id));
    }

    public void sendIconEffectFlag(Player player, int id) {
        PlayerAppearancePresenter.gI().sendIconEffectFlag(player, getFlagBag(id));
    }

    public void sendListFlagClan(Player pl) {
        PlayerAppearancePresenter.gI().sendListFlagClan(pl, getFlagsForChooseClan());
    }

    public FlagBag getFlagBag(int id) {
        for (FlagBag fb : Manager.FLAGS_BAGS) {
            if (fb.id == id) {
                return fb;
            }
        }
        return null;
    }

    public List<FlagBag> getFlagsForChooseClan() {
        if (flagClan.isEmpty()) {
            int[] flagsId = {0, 8, 7, 6, 5, 4, 3, 2, 1, 18, 17, 16, 15, 14, 13,
                12, 11, 10, 9, 27, 26, 25, 24, 23, 36, 32, 33, 34, 35, 19, 22, 21, 20, 29, 37, 38,
                69, 70, 71, 77, 78, 79
            };
            for (int i = 0; i < flagsId.length; i++) {
                flagClan.add(getFlagBag(flagsId[i]));
            }
        }
        return flagClan;
    }
}
