package nro.server.managers;

import java.util.ArrayList;
import java.util.List;
import nro.models.player.Player;
import nro.models.player.system.GiftCode;
import nro.repositories.GiftCodeRepository;
import nro.services.InventoryService;
import nro.services.Service;
import nro.services.map.NpcService;

public class GiftCodeManager {

    public String name;
    public volatile List<GiftCode> listGiftCode = java.util.Collections.emptyList();

    private GiftCodeManager() {
    }

    private static final class Holder {
        private static final GiftCodeManager INSTANCE = new GiftCodeManager();
    }

    public static GiftCodeManager gI() {
        return Holder.INSTANCE;
    }

    public synchronized GiftCode checkUseGiftCode(Player player, String code) {
        for (GiftCode giftCode : listGiftCode) {
            if (giftCode.code.equals(code)) {
                if (giftCode.countLeft != -1 && giftCode.countLeft <= 0) {
                    Service.gI().sendThongBaoOK(player, "Giftcode đã hết");
                    return null;
                } else if (giftCode.isUsedGiftCode(player)) {
                    Service.gI().sendThongBaoOK(player, "Tham lam!");
                    return null;
                }
                if (InventoryService.gI().getCountEmptyBag(player) < giftCode.detail.size()) {
                    Service.gI().sendThongBaoOK(player, "Cần tối thiểu " + giftCode.detail.size() + " ô hành trang trống");
                    return null;
                }
                if (giftCode.countLeft != -1) {
                    if (!GiftCodeRepository.gI().updateCountLeft(giftCode.id)) {
                        giftCode.countLeft = 0;
                        Service.gI().sendThongBaoOK(player, "Giftcode đã hết lượt sử dụng!");
                        return null;
                    }
                    giftCode.countLeft -= 1;
                }
                player.giftCode.add(code);
                return giftCode;
            }
        }
        return null;
    }

    public boolean updateGiftCode(GiftCode giftcode) {
        if (giftcode.countLeft == -1) {
            return true;
        }
        return GiftCodeRepository.gI().updateCountLeft(giftcode.id);
    }

    public synchronized void checkInfomationGiftCode(Player p) {
        StringBuilder sb = new StringBuilder();
        for (GiftCode giftCode : listGiftCode) {
            sb.append("Code: ").append(giftCode.code).append(", Số lượng còn lại: ").append(giftCode.countLeft).append("\b")
                    .append("Ngày tạo: ")
                    .append(giftCode.datecreate).append(", Ngày hết hạn: ").append(giftCode.dateexpired)
                    .append("\n");
        }
        if (sb.length() > 0) {
            sb.deleteCharAt(sb.length() - 1);
        }
        NpcService.gI().createTutorial(p, 5073, sb.toString());
    }

    public int reload() {
        return reloadGiftCodes();
    }

    public int reloadGiftCodes() {
        List<GiftCode> fresh = GiftCodeRepository.gI().loadAll();
        listGiftCode = List.copyOf(fresh);
        return fresh.size();
    }
}
