package nro.services;

import nro.models.item.Item;
import nro.models.map.ItemMap;
import nro.models.player.Player;
import nro.utils.Util;

/**
 * Dịch vụ chuyên trách quản lý toàn bộ cơ chế, hiệu ứng và vòng đời của Vệ Tinh (Satellite).
 * Tự động đọc chỉ số từ chính ItemOption của vật phẩm (Data-Driven, Zero-Hardcode):
 * - Option 81 (KI+#%/30s): Hồi phục % KI mỗi 30 giây theo đúng param của option.
 * - Option 80 (HP+#%/30s): Hồi phục % HP mỗi 30 giây theo đúng param của option.
 * - Option 83: Tăng % Tiềm năng/Sức mạnh khi đánh quái theo đúng param của option.
 * - Option 82: Không bị quái chủ động đánh và giảm % sát thương theo đúng param của option.
 */
public class SatelliteService {

    private SatelliteService() {
    }

    private static final class Holder {
        private static final SatelliteService INSTANCE = new SatelliteService();
    }

    public static SatelliteService gI() {
        return Holder.INSTANCE;
    }

    public boolean isSatellite(ItemMap itemMap) {
        return itemMap != null && itemMap.itemTemplate != null && itemMap.itemTemplate.type == 22;
    }

    public void update(ItemMap itemMap) {
        if (itemMap == null || itemMap.zone == null || !isSatellite(itemMap)) {
            return;
        }
        for (Player pl : itemMap.zone.getPlayers()) {
            if (pl != null && !pl.isDie() && Util.getDistance(pl.location.x, pl.location.y, itemMap.x, itemMap.y) < 200
                    && pl.satellite != null && (pl.id == itemMap.playerId || (itemMap.clanId != -1 && pl.clan != null && pl.clan.id == itemMap.clanId))) {
                applyBuff(pl, itemMap);
            }
        }
    }

    private void applyBuff(Player pl, ItemMap itemMap) {
        Item item = ItemService.gI().createItemFromItemMap(itemMap);
        if (item == null) {
            return;
        }

        // Option 81: Hồi phục % KI mỗi 30 giây (Vệ Tinh Trí Lực)
        int kiParam = item.getOptionParam(81);
        if (kiParam > 0 && !pl.satellite.isMP) {
            pl.satellite.isMP = true;
            pl.satellite.lastMPTime = System.currentTimeMillis();
            if (pl.nPoint.mp < pl.nPoint.mpMax) {
                int addMp = Math.max(1, (int) ((long) pl.nPoint.mpMax * kiParam / 100));
                pl.nPoint.addMp(addMp);
                PlayerService.gI().sendInfoMp(pl);
            }
        }

        // Option 83: Tăng % Tiềm năng/Sức mạnh khi đánh quái (Vệ Tinh Trí Tuệ)
        int tnParam = item.getOptionParam(83);
        if (tnParam > 0) {
            pl.satellite.percentIntelligent = tnParam;
            pl.satellite.isIntelligent = true;
            pl.satellite.lastIntelligentTime = System.currentTimeMillis();
        }

        // Option 82: Không bị quái chủ động đánh & Giảm % sát thương quái (Vệ Tinh Phòng Thủ)
        int defParam = item.getOptionParam(82);
        if (defParam > 0) {
            pl.satellite.percentDefend = defParam;
            pl.satellite.isDefend = true;
            pl.satellite.lastDefendTime = System.currentTimeMillis();
        }

        // Option 80: Hồi phục % HP mỗi 30 giây (Vệ Tinh Sinh Lực)
        int hpParam = item.getOptionParam(80);
        if (hpParam > 0 && !pl.satellite.isHP) {
            pl.satellite.isHP = true;
            pl.satellite.lastHPTime = System.currentTimeMillis();
            if (pl.nPoint.hp < pl.nPoint.hpMax) {
                int addHp = Math.max(1, (int) ((long) pl.nPoint.hpMax * hpParam / 100));
                pl.nPoint.addHp(addHp);
                PlayerService.gI().sendInfoHp(pl);
                Service.gI().Send_Info_NV(pl);
            }
        }
    }
}
