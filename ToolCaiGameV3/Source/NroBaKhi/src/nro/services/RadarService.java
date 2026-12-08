package nro.services;

import nro.models.radar.Card;
import nro.models.radar.OptionCard;
import nro.models.radar.RadarCard;
import nro.models.player.Player;
import nro.protocol.presenter.RadarPresenter;
import nro.repositories.SkillAndClassRepository;
import java.util.ArrayList;
import java.util.List;
import nro.utils.Logger;

/**
 *
 * @author By Mr Blue
 * 
 */

public class RadarService {

    public List<RadarCard> RADAR_TEMPLATE = SkillAndClassRepository.RADAR_TEMPLATE;

    private RadarService() {
    }

    private static final class Holder {
        private static final RadarService INSTANCE = new RadarService();
    }

    public static RadarService gI() {
        return Holder.INSTANCE;
    }

    public void sendRadar(Player pl, List<Card> cards) {
        RadarPresenter.gI().sendRadar(pl, cards, RADAR_TEMPLATE);
    }

    public void Radar1(Player pl, short id, int use) {
        RadarPresenter.gI().sendRadarUse(pl, id, use);
    }

    public void RadarSetLevel(Player pl, int id, int level) {
        RadarPresenter.gI().sendRadarSetLevel(pl, id, level);
    }

    public void RadarSetAmount(Player pl, int id, int amount, int max_amount) {
        RadarPresenter.gI().sendRadarSetAmount(pl, id, amount, max_amount);
    }

    public void sendAura(Player pl, int id_Aura, int id_Eff_Set_Item) {
        RadarPresenter.gI().sendAura(pl, id_Aura, id_Eff_Set_Item);
    }
}
