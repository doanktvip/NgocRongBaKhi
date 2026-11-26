package nro.models.player;

import nro.consts.ConstPlayer;
import lombok.Setter;
import nro.models.item.Item.ItemOption;
import nro.utils.Util;

/**
 *
 * @author By Mr Blue
 * 
 */

public class Fusion {

    public static final int TIME_FUSION = 600000;

    @Setter
    private Player player;
    public byte typeFusion;
    public long lastTimeFusion;
    public Fusion(Player player) {
        this.player = player;
    }

    public void update() {
        if (typeFusion == ConstPlayer.LUONG_LONG_NHAT_THE && Util.canDoWithTime(lastTimeFusion, TIME_FUSION)) {
            this.player.pet.unFusion();
        }
    }

    /**
     * Tự động nạp chỉ số và cấp độ từ Bông tai Porata cấp 2 / cấp 3 trong hành trang
     */
    public void applyPorataOptions(NPoint point) {
        if (point == null || this.player == null || this.player.inventory == null || this.player.inventory.itemsBag == null) {
            return;
        }
        int porataTemplateId = -1;
        if (this.typeFusion == ConstPlayer.HOP_THE_PORATA2) {
            porataTemplateId = 921;
        } else if (this.typeFusion == ConstPlayer.HOP_THE_PORATA3) {
            porataTemplateId = 1819;
        }
        if (porataTemplateId == -1) {
            return;
        }
        final int targetId = porataTemplateId;
        this.player.inventory.itemsBag.stream()
                .filter(it -> it != null && it.isNotNullItem() && it.template != null && it.template.id == targetId)
                .findFirst()
                .ifPresent(btc -> {
                    if (btc.itemOptions != null) {
                        for (ItemOption io : btc.itemOptions) {
                            if (io != null && io.optionTemplate != null) {
                                point.addOption(io);
                                if (io.optionTemplate.id == 72) {
                                    point.levelBT = io.param;
                                }
                            }
                        }
                    }
                });
    }
    
    public void dispose(){
        this.player = null;
    }

}
