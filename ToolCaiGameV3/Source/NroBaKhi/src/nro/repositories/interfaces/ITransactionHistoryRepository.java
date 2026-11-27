package nro.repositories.interfaces;

import java.util.List;
import nro.models.item.Item;
import nro.models.player.Player;

/**
 * Interface cho kho lưu trữ lịch sử giao dịch (bảng history_transaction).
 */
public interface ITransactionHistoryRepository {

    void logTransaction(Player pl1, Player pl2,
                        int goldP1, int goldP2, List<Item> itemP1, List<Item> itemP2,
                        List<Item> bag1Before, List<Item> bag2Before,
                        List<Item> bag1After, List<Item> bag2After,
                        long gold1Before, long gold2Before, long gold1After, long gold2After);

    void insertRaw(String player1, String player2, String itemPlayer1, String itemPlayer2,
                   String beforeTran1, String beforeTran2, String afterTran1, String afterTran2);

    void deleteOlderThanDays(int days);
}
