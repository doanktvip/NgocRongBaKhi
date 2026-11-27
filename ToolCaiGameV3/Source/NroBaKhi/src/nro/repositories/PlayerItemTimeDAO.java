package nro.repositories;

import java.sql.ResultSet;
import nro.data.LocalResultSet;
import nro.models.intrinsic.IntrinsicPlayer;
import nro.models.item.ItemTime;
import nro.models.player.Charms;
import nro.models.player.Player;
import nro.services.IntrinsicService;
import nro.utils.Logger;
import org.json.simple.JSONArray;
import org.json.simple.JSONValue;

/**
 * Sub-DAO chuyên trách nạp và tuần tự hóa (serialize) dữ liệu Bùa ngải & Thời gian hiệu ứng vật phẩm:
 * - data_intrinsic: Nội tại nhân vật
 * - data_item_time: 32 mốc thời gian bùa/vật phẩm ăn
 * - data_charm: 10 mốc thời gian bùa chú Hạt Mít
 */
public class PlayerItemTimeDAO {

    public static String serializeIntrinsic(IntrinsicPlayer ip) {
        JSONArray arr = new JSONArray();
        if (ip != null && ip.intrinsic != null) {
            arr.add(ip.intrinsic.id);
            arr.add(ip.intrinsic.param1);
            arr.add(ip.countOpen);
        } else {
            arr.add(0);
            arr.add(0);
            arr.add(0);
        }
        return arr.toJSONString();
    }

    public static String serializeItemTime(ItemTime it) {
        JSONArray arr = new JSONArray();
        if (it != null) {
            arr.add((it.isUseBoHuyet ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - it.lastTimeBoHuyet)) : 0));
            arr.add((it.isUseBoHuyet2 ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - it.lastTimeBoHuyet2)) : 0));
            arr.add((it.isUseBoKhi ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - it.lastTimeBoKhi)) : 0));
            arr.add((it.isUseBoKhi2 ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - it.lastTimeBoKhi2)) : 0));
            arr.add((it.isUseGiapXen ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - it.lastTimeGiapXen)) : 0));
            arr.add((it.isUseGiapXen2 ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - it.lastTimeGiapXen2)) : 0));
            arr.add((it.isUseCuongNo ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - it.lastTimeCuongNo)) : 0));
            arr.add((it.isUseCuongNo2 ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - it.lastTimeCuongNo2)) : 0));
            arr.add((it.isUseAnDanh ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - it.lastTimeAnDanh)) : 0));
            arr.add((it.isUseAnDanh2 ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - it.lastTimeAnDanh2)) : 0));
            arr.add((it.isOpenPower ? (ItemTime.TIME_OPEN_POWER - (System.currentTimeMillis() - it.lastTimeOpenPower)) : 0));
            arr.add((it.isUseMayDo ? (ItemTime.TIME_MAY_DO - (System.currentTimeMillis() - it.lastTimeUseMayDo)) : 0));
            arr.add((it.isUseCoBonLa ? (ItemTime.TIME_CO_BON_LA - (System.currentTimeMillis() - it.lastTimeUseCoBonLa)) : 0));
            arr.add((it.isUseKhoBauX2 ? (ItemTime.TIME_MAY_DO - (System.currentTimeMillis() - it.lastTimeUseKhoBauX2)) : 0));
            arr.add((it.isUseBuaSanta ? (ItemTime.TIME_BUA_SANTA - (System.currentTimeMillis() - it.lastTimeBuaSanta)) : 0));
            arr.add((it.isEatMeal ? (ItemTime.TIME_EAT_MEAL - (System.currentTimeMillis() - it.lastTimeEatMeal)) : 0));
            arr.add(it.iconMeal);
            arr.add((it.isUseTDLT ? ((it.timeTDLT - (System.currentTimeMillis() - it.lastTimeUseTDLT)) / 60 / 1000) : 0));
            arr.add((it.isUseCMS ? (ItemTime.TIME_CMS - (System.currentTimeMillis() - it.lastTimeUseCMS)) : 0));
            arr.add((it.isUseGTPT ? (ItemTime.TIME_ITEM - (System.currentTimeMillis() - it.lastTimeUseGTPT)) : 0));
            arr.add((it.isUseDK ? (ItemTime.TIME_DK - (System.currentTimeMillis() - it.lastTimeUseDK)) : 0));
            arr.add((it.isUseRX ? ((it.timeRX - (System.currentTimeMillis() - it.lastTimeUseRX)) / 60 / 1000) : 0));
            arr.add((it.isEatMeal2 ? (ItemTime.TIME_EAT_MEAL - (System.currentTimeMillis() - it.lastTimeEatMeal2)) : 0));
            arr.add(it.iconMeal2);
            arr.add(0);
            arr.add((it.isUseNCD ? (ItemTime.TIME_NCD - (System.currentTimeMillis() - it.lastTimeUseNCD)) : 0));
            arr.add((it.isUseNuocMia1 ? (ItemTime.TIME_NUOC_MIA1 - (System.currentTimeMillis() - it.lastTimeUseNuocMia1)) : 0));
            arr.add((it.isUseNuocMia2 ? (ItemTime.TIME_NUOC_MIA2 - (System.currentTimeMillis() - it.lastTimeUseNuocMia2)) : 0));
            arr.add((it.isUseNuocMia3 ? (ItemTime.TIME_NUOC_MIA3 - (System.currentTimeMillis() - it.lastTimeUseNuocMia3)) : 0));
            arr.add((it.isUseKilis ? (ItemTime.TIME_KILIS - (System.currentTimeMillis() - it.lastTimeUseKilis)) : 0));
            arr.add(0);
            arr.add(0);
        } else {
            for (int i = 0; i < 32; i++) {
                arr.add(0);
            }
        }
        return arr.toJSONString();
    }

    public static String serializeCharms(Charms ch) {
        JSONArray arr = new JSONArray();
        if (ch != null) {
            arr.add(ch.tdTriTue);
            arr.add(ch.tdManhMe);
            arr.add(ch.tdDaTrau);
            arr.add(ch.tdOaiHung);
            arr.add(ch.tdBatTu);
            arr.add(ch.tdDeoDai);
            arr.add(ch.tdThuHut);
            arr.add(ch.tdDeTu);
            arr.add(ch.tdTriTue3);
            arr.add(ch.tdTriTue4);
        } else {
            long now = System.currentTimeMillis();
            for (int i = 0; i < 10; i++) {
                arr.add(now);
            }
        }
        return arr.toJSONString();
    }

    public static void loadIntrinsic(Player player, String jsonIntrinsic) {
        if (jsonIntrinsic == null || jsonIntrinsic.isEmpty()) {
            return;
        }
        try {
            JSONArray dataArray = (JSONArray) JSONValue.parse(jsonIntrinsic);
            if (dataArray != null && !dataArray.isEmpty()) {
                byte intrinsicId = Byte.parseByte(String.valueOf(dataArray.get(0)));
                player.playerIntrinsic.intrinsic = IntrinsicService.gI().getIntrinsicById(intrinsicId);
                if (dataArray.size() > 1) {
                    player.playerIntrinsic.intrinsic.param1 = Short.parseShort(String.valueOf(dataArray.get(1)));
                }
                if (dataArray.size() == 3) {
                    player.playerIntrinsic.countOpen = Byte.parseByte(String.valueOf(dataArray.get(2)));
                } else if (dataArray.size() > 3) {
                    player.playerIntrinsic.intrinsic.param2 = Short.parseShort(String.valueOf(dataArray.get(2)));
                    player.playerIntrinsic.countOpen = Byte.parseByte(String.valueOf(dataArray.get(3)));
                }
            }
        } catch (Exception e) {
            Logger.logException(PlayerItemTimeDAO.class, e, "Lỗi nạp data_intrinsic player=" + player.name);
        }
    }

    public static void loadItemTime(Player player, String jsonItemTime) {
        if (jsonItemTime == null || jsonItemTime.isEmpty()) {
            return;
        }
        try {
            JSONArray dataArray = (JSONArray) JSONValue.parse(jsonItemTime);
            if (dataArray == null || dataArray.isEmpty()) {
                return;
            }

            int timeBoHuyet = Integer.parseInt(String.valueOf(dataArray.get(0)));
            int timeBoHuyet2 = Integer.parseInt(String.valueOf(dataArray.get(1)));
            int timeBoKhi = Integer.parseInt(String.valueOf(dataArray.get(2)));
            int timeBoKhi2 = Integer.parseInt(String.valueOf(dataArray.get(3)));
            int timeGiapXen = Integer.parseInt(String.valueOf(dataArray.get(4)));
            int timeGiapXen2 = Integer.parseInt(String.valueOf(dataArray.get(5)));
            int timeCuongNo = Integer.parseInt(String.valueOf(dataArray.get(6)));
            int timeCuongNo2 = Integer.parseInt(String.valueOf(dataArray.get(7)));
            int timeAnDanh = Integer.parseInt(String.valueOf(dataArray.get(8)));
            int timeAnDanh2 = Integer.parseInt(String.valueOf(dataArray.get(9)));

            int timeOpenPower = dataArray.size() > 10 ? Integer.parseInt(String.valueOf(dataArray.get(10))) : 0;
            int timeMayDo = dataArray.size() > 11 ? Integer.parseInt(String.valueOf(dataArray.get(11))) : 0;
            int timeCoBonLa = dataArray.size() > 12 ? Integer.parseInt(String.valueOf(dataArray.get(12))) : 0;
            int timeKhoBauX2 = dataArray.size() > 13 ? Integer.parseInt(String.valueOf(dataArray.get(13))) : 0;
            int timeBuaSanta = dataArray.size() > 14 ? Integer.parseInt(String.valueOf(dataArray.get(14))) : 0;
            int timeMeal = dataArray.size() > 15 ? Integer.parseInt(String.valueOf(dataArray.get(15))) : 0;
            int iconMeal = dataArray.size() > 16 ? Integer.parseInt(String.valueOf(dataArray.get(16))) : 0;
            int timeUseTDLT = dataArray.size() > 17 ? Integer.parseInt(String.valueOf(dataArray.get(17))) : 0;
            int timeUseCMS = dataArray.size() > 18 ? Integer.parseInt(String.valueOf(dataArray.get(18))) : 0;
            int timeUseGTPT = dataArray.size() > 19 ? Integer.parseInt(String.valueOf(dataArray.get(19))) : 0;
            int timeUseDK = dataArray.size() > 20 ? Integer.parseInt(String.valueOf(dataArray.get(20))) : 0;
            int timeUseRX = dataArray.size() > 21 ? Integer.parseInt(String.valueOf(dataArray.get(21))) : 0;
            int timeMeal2 = dataArray.size() > 22 ? Integer.parseInt(String.valueOf(dataArray.get(22))) : 0;
            int iconMeal2 = dataArray.size() > 23 ? Integer.parseInt(String.valueOf(dataArray.get(23))) : 0;
            int timeUseNCD = dataArray.size() > 24 ? Integer.parseInt(String.valueOf(dataArray.get(24))) : 0;
            long timeNuocMia1 = dataArray.size() > 25 ? Long.parseLong(String.valueOf(dataArray.get(25))) : 0;
            long timeNuocMia2 = dataArray.size() > 26 ? Long.parseLong(String.valueOf(dataArray.get(26))) : 0;
            long timeNuocMia3 = dataArray.size() > 27 ? Long.parseLong(String.valueOf(dataArray.get(27))) : 0;
            long timeKilis = dataArray.size() > 28 ? Long.parseLong(String.valueOf(dataArray.get(28))) : 0;

            player.itemTime.lastTimeBoHuyet = System.currentTimeMillis() - (ItemTime.TIME_ITEM - timeBoHuyet);
            player.itemTime.lastTimeBoHuyet2 = System.currentTimeMillis() - (ItemTime.TIME_ITEM - timeBoHuyet2);
            player.itemTime.lastTimeBoKhi = System.currentTimeMillis() - (ItemTime.TIME_ITEM - timeBoKhi);
            player.itemTime.lastTimeBoKhi2 = System.currentTimeMillis() - (ItemTime.TIME_ITEM - timeBoKhi2);
            player.itemTime.lastTimeGiapXen = System.currentTimeMillis() - (ItemTime.TIME_ITEM - timeGiapXen);
            player.itemTime.lastTimeGiapXen2 = System.currentTimeMillis() - (ItemTime.TIME_ITEM - timeGiapXen2);
            player.itemTime.lastTimeCuongNo = System.currentTimeMillis() - (ItemTime.TIME_ITEM - timeCuongNo);
            player.itemTime.lastTimeCuongNo2 = System.currentTimeMillis() - (ItemTime.TIME_ITEM - timeCuongNo2);
            player.itemTime.lastTimeAnDanh = System.currentTimeMillis() - (ItemTime.TIME_ITEM - timeAnDanh);
            player.itemTime.lastTimeAnDanh2 = System.currentTimeMillis() - (ItemTime.TIME_ITEM - timeAnDanh2);
            player.itemTime.lastTimeOpenPower = System.currentTimeMillis() - (ItemTime.TIME_OPEN_POWER - timeOpenPower);
            player.itemTime.lastTimeUseMayDo = System.currentTimeMillis() - (ItemTime.TIME_MAY_DO - timeMayDo);
            player.itemTime.lastTimeUseCoBonLa = System.currentTimeMillis() - (ItemTime.TIME_CO_BON_LA - timeCoBonLa);
            player.itemTime.lastTimeUseKhoBauX2 = System.currentTimeMillis() - (ItemTime.TIME_MAY_DO - timeKhoBauX2);
            player.itemTime.lastTimeBuaSanta = System.currentTimeMillis() - (ItemTime.TIME_BUA_SANTA - timeBuaSanta);
            player.itemTime.lastTimeEatMeal = System.currentTimeMillis() - (ItemTime.TIME_EAT_MEAL - timeMeal);
            player.itemTime.timeTDLT = timeUseTDLT * 60 * 1000;
            player.itemTime.lastTimeUseTDLT = System.currentTimeMillis();
            player.itemTime.lastTimeUseCMS = System.currentTimeMillis() - (ItemTime.TIME_CMS - timeUseCMS);
            player.itemTime.lastTimeUseGTPT = System.currentTimeMillis() - (ItemTime.TIME_ITEM - timeUseGTPT);
            player.itemTime.lastTimeUseDK = System.currentTimeMillis() - (ItemTime.TIME_DK - timeUseDK);
            player.itemTime.timeRX = timeUseRX * 60 * 1000;
            player.itemTime.lastTimeUseRX = System.currentTimeMillis();
            player.itemTime.lastTimeEatMeal2 = System.currentTimeMillis() - (ItemTime.TIME_EAT_MEAL - timeMeal2);
            player.itemTime.lastTimeUseNCD = System.currentTimeMillis() - (ItemTime.TIME_NCD - timeUseNCD);
            player.itemTime.lastTimeUseNuocMia1 = System.currentTimeMillis() - (ItemTime.TIME_NUOC_MIA1 - timeNuocMia1);
            player.itemTime.lastTimeUseNuocMia2 = System.currentTimeMillis() - (ItemTime.TIME_NUOC_MIA2 - timeNuocMia2);
            player.itemTime.lastTimeUseNuocMia3 = System.currentTimeMillis() - (ItemTime.TIME_NUOC_MIA3 - timeNuocMia3);
            player.itemTime.lastTimeUseKilis = System.currentTimeMillis() - (ItemTime.TIME_KILIS - timeKilis);

            player.itemTime.iconMeal = iconMeal;
            player.itemTime.iconMeal2 = iconMeal2;
            player.itemTime.isUseBoHuyet = timeBoHuyet != 0;
            player.itemTime.isUseBoHuyet2 = timeBoHuyet2 != 0;
            player.itemTime.isUseBoKhi = timeBoKhi != 0;
            player.itemTime.isUseBoKhi2 = timeBoKhi2 != 0;
            player.itemTime.isUseGiapXen = timeGiapXen != 0;
            player.itemTime.isUseGiapXen2 = timeGiapXen2 != 0;
            player.itemTime.isUseCuongNo = timeCuongNo != 0;
            player.itemTime.isUseCuongNo2 = timeCuongNo2 != 0;
            player.itemTime.isUseAnDanh = timeAnDanh != 0;
            player.itemTime.isUseAnDanh2 = timeAnDanh2 != 0;
            player.itemTime.isOpenPower = timeOpenPower != 0;
            player.itemTime.isUseMayDo = timeMayDo != 0;
            player.itemTime.isUseCoBonLa = timeCoBonLa != 0;
            player.itemTime.isUseKhoBauX2 = timeKhoBauX2 != 0;
            player.itemTime.isUseBuaSanta = timeBuaSanta != 0;
            player.itemTime.isEatMeal = timeMeal != 0;
            player.itemTime.isUseTDLT = timeUseTDLT != 0;
            player.itemTime.isUseCMS = timeUseCMS != 0;
            player.itemTime.isUseGTPT = timeUseGTPT != 0;
            player.itemTime.isUseDK = timeUseDK != 0;
            player.itemTime.isUseRX = timeUseRX != 0;
            player.itemTime.isEatMeal2 = timeMeal2 != 0;
            player.itemTime.isUseNCD = timeUseNCD != 0;
            player.itemTime.isUseKilis = timeKilis != 0;
            player.itemTime.isUseNuocMia1 = timeNuocMia1 != 0;
            player.itemTime.isUseNuocMia2 = timeNuocMia2 != 0;
            player.itemTime.isUseNuocMia3 = timeNuocMia3 != 0;
        } catch (Exception e) {
            Logger.logException(PlayerItemTimeDAO.class, e, "Lỗi nạp data_item_time player=" + player.name);
        }
    }

    public static void loadCharms(Player player, String jsonCharm) {
        if (jsonCharm == null || jsonCharm.isEmpty()) {
            return;
        }
        try {
            JSONArray dataArray = (JSONArray) JSONValue.parse(jsonCharm);
            if (dataArray != null && dataArray.size() >= 10) {
                player.charms.tdTriTue = Long.parseLong(String.valueOf(dataArray.get(0)));
                player.charms.tdManhMe = Long.parseLong(String.valueOf(dataArray.get(1)));
                player.charms.tdDaTrau = Long.parseLong(String.valueOf(dataArray.get(2)));
                player.charms.tdOaiHung = Long.parseLong(String.valueOf(dataArray.get(3)));
                player.charms.tdBatTu = Long.parseLong(String.valueOf(dataArray.get(4)));
                player.charms.tdDeoDai = Long.parseLong(String.valueOf(dataArray.get(5)));
                player.charms.tdThuHut = Long.parseLong(String.valueOf(dataArray.get(6)));
                player.charms.tdDeTu = Long.parseLong(String.valueOf(dataArray.get(7)));
                player.charms.tdTriTue3 = Long.parseLong(String.valueOf(dataArray.get(8)));
                player.charms.tdTriTue4 = Long.parseLong(String.valueOf(dataArray.get(9)));
            }
        } catch (Exception e) {
            Logger.logException(PlayerItemTimeDAO.class, e, "Lỗi nạp data_charm player=" + player.name);
        }
    }

    /**
     * Nạp toàn bộ dữ liệu Bùa ngải & Thời gian hiệu ứng từ ResultSet
     */
    public static void loadAll(Player player, ResultSet rs) throws Exception {
        loadIntrinsic(player, rs.getString("data_intrinsic"));
        loadItemTime(player, rs.getString("data_item_time"));
        loadCharms(player, rs.getString("data_charm"));
    }

    public static void loadAll(Player player, LocalResultSet rs) throws Exception {
        loadIntrinsic(player, rs.getString("data_intrinsic"));
        loadItemTime(player, rs.getString("data_item_time"));
        loadCharms(player, rs.getString("data_charm"));
    }
}
