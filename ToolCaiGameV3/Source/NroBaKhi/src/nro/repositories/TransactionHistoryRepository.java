package nro.repositories;

import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.Timestamp;
import java.util.List;
import nro.data.LocalManager;
import nro.models.item.Item;
import nro.models.player.Player;
import nro.repositories.interfaces.ITransactionHistoryRepository;
import nro.utils.Logger;
import nro.utils.TimeUtil;

/**
 * Repository xử lý lưu trữ và dọn dẹp lịch sử giao dịch (bảng history_transaction).
 */
public final class TransactionHistoryRepository implements ITransactionHistoryRepository {

    private static final TransactionHistoryRepository INSTANCE = new TransactionHistoryRepository();

    private TransactionHistoryRepository() {
    }

    public static TransactionHistoryRepository gI() {
        return INSTANCE;
    }

    @Override
    public void logTransaction(Player pl1, Player pl2,
                               int goldP1, int goldP2, List<Item> itemP1, List<Item> itemP2,
                               List<Item> bag1Before, List<Item> bag2Before,
                               List<Item> bag1After, List<Item> bag2After,
                               long gold1Before, long gold2Before, long gold1After, long gold2After) {
        String player1 = pl1.name + " (" + pl1.id + ") [Gold:" + gold1Before + "->" + gold1After + "]";
        String player2 = pl2.name + " (" + pl2.id + ") [Gold:" + gold2Before + "->" + gold2After + "]";
        StringBuilder itemPlayer1 = new StringBuilder("Gold: ").append(goldP1).append(", ");
        StringBuilder itemPlayer2 = new StringBuilder("Gold: ").append(goldP2).append(", ");

        java.util.Map<Short, Integer> mapGD1 = new java.util.LinkedHashMap<>();
        java.util.Map<Short, String> nameMap1 = new java.util.HashMap<>();
        for (Item item : itemP1) {
            if (item != null && item.isNotNullItem()) {
                mapGD1.put(item.template.id, mapGD1.getOrDefault(item.template.id, 0) + item.quantityGD);
                nameMap1.put(item.template.id, item.template.name);
            }
        }
        for (java.util.Map.Entry<Short, Integer> entry : mapGD1.entrySet()) {
            itemPlayer1.append(nameMap1.get(entry.getKey())).append(" (x").append(entry.getValue()).append("),");
        }

        java.util.Map<Short, Integer> mapGD2 = new java.util.LinkedHashMap<>();
        java.util.Map<Short, String> nameMap2 = new java.util.HashMap<>();
        for (Item item : itemP2) {
            if (item != null && item.isNotNullItem()) {
                mapGD2.put(item.template.id, mapGD2.getOrDefault(item.template.id, 0) + item.quantityGD);
                nameMap2.put(item.template.id, item.template.name);
            }
        }
        for (java.util.Map.Entry<Short, Integer> entry : mapGD2.entrySet()) {
            itemPlayer2.append(nameMap2.get(entry.getKey())).append(" (x").append(entry.getValue()).append("),");
        }

        StringBuilder beforeTran1 = new StringBuilder();
        StringBuilder beforeTran2 = new StringBuilder();
        for (Item item : bag1Before) {
            if (item != null && item.isNotNullItem()) {
                beforeTran1.append(item.template.name).append(" (x").append(item.quantity).append("),");
            }
        }
        for (Item item : bag2Before) {
            if (item != null && item.isNotNullItem()) {
                beforeTran2.append(item.template.name).append(" (x").append(item.quantity).append("),");
            }
        }
        StringBuilder afterTran1 = new StringBuilder();
        StringBuilder afterTran2 = new StringBuilder();
        for (Item item : bag1After) {
            if (item != null && item.isNotNullItem()) {
                afterTran1.append(item.template.name).append(" (x").append(item.quantity).append("),");
            }
        }
        for (Item item : bag2After) {
            if (item != null && item.isNotNullItem()) {
                afterTran2.append(item.template.name).append(" (x").append(item.quantity).append("),");
            }
        }
        insertRaw(player1, player2, itemPlayer1.toString(), itemPlayer2.toString(),
                beforeTran1.toString(), beforeTran2.toString(), afterTran1.toString(), afterTran2.toString());
    }

    @Override
    public void insertRaw(String player1, String player2, String itemPlayer1, String itemPlayer2,
                          String beforeTran1, String beforeTran2, String afterTran1, String afterTran2) {
        try {
            LocalManager.executeUpdate(
                    "INSERT INTO history_transaction (player_1, player_2, item_player_1, item_player_2, bag_1_before_tran, bag_2_before_tran, bag_1_after_tran, bag_2_after_tran, time_tran) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    player1, player2, itemPlayer1, itemPlayer2, beforeTran1, beforeTran2, afterTran1, afterTran2, new Timestamp(System.currentTimeMillis()));
        } catch (Exception ex) {
            Logger.logException(TransactionHistoryRepository.class, ex, "Lỗi lưu lịch sử giao dịch");
        }
    }

    @Override
    public void deleteOlderThanDays(int days) {
        long millis = (long) days * 24L * 60L * 60L * 1000L;
        String cutoff = TimeUtil.getTimeBeforeCurrent(millis, "yyyy-MM-dd");
        try (Connection con = LocalManager.getConnection();
             PreparedStatement ps = con.prepareStatement("DELETE FROM history_transaction WHERE time_tran < ?")) {
            ps.setString(1, cutoff);
            ps.executeUpdate();
        } catch (Exception e) {
            Logger.logException(TransactionHistoryRepository.class, e, "Lỗi xóa lịch sử giao dịch cũ");
        }
    }
}
