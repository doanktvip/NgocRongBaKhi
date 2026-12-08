package nro.services.map;

import nro.models.map.Zone;
import nro.models.player.Player;
import nro.protocol.presenter.EffectPresenter;

/**
 * Service quản lý hiệu ứng thời tiết, bão tuyết, mưa, lá bay trên Map
 */
public class EffectMapService {

    private EffectMapService() {

    }

    private static class Holder {
        private static final EffectMapService INSTANCE = new EffectMapService();
    }

    public static EffectMapService gI() {
        return Holder.INSTANCE;
    }

    public void sendEffectMapToPlayer(Player player, int id, int layer, int loop, int x, int y, int delay) {
        EffectPresenter.gI().sendEffectMapToPlayer(player, id, layer, loop, x, y, delay);
    }

    public void sendEffectMapToAllInMap(Zone zone, int id, int layer, int loop, int x, int y, int delay) {
        EffectPresenter.gI().sendEffectMapToAllInMap(zone, id, layer, loop, x, y, delay);
    }

    public void sendEffectMapToAllInMap(Player player, int id, int layer, int loop, int x, int y, int delay) {
        EffectPresenter.gI().sendEffectMapToAllInMap(player, id, layer, loop, x, y, delay);
    }

}
