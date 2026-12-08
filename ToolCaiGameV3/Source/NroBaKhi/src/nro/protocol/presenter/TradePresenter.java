package nro.protocol.presenter;

import java.util.List;
import nro.models.item.Item;
import nro.models.player.Player;
import nro.network.Message;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Presenter chịu trách nhiệm đóng gói các gói tin giao dịch (cmd -86).
 */
public final class TradePresenter {

    private static final Logger log = LoggerFactory.getLogger(TradePresenter.class);

    private TradePresenter() {
    }

    private static final class Holder {
        private static final TradePresenter INSTANCE = new TradePresenter();
    }

    public static TradePresenter gI() {
        return Holder.INSTANCE;
    }

    public void openTabTrade(Player player1, Player player2) {
        if (player1 == null || player2 == null) return;
        Message msg = null;
        try {
            msg = new Message(-86);
            msg.writer().writeByte(1);
            msg.writer().writeInt((int) player1.id);
            player2.sendMessage(msg);
            msg.cleanup();
            msg = new Message(-86);
            msg.writer().writeByte(1);
            msg.writer().writeInt((int) player2.id);
            player1.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Khong the mo tab giao dich giua {} va {}", player1.id, player2.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendUpdateGoldTrade(Player pl) {
        if (pl == null) return;
        Message msg = null;
        try {
            msg = new Message(-86);
            msg.writer().writeByte(5);
            msg.writer().writeInt(0);
            pl.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendUpdateGoldTrade cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void removeItemTrade(Player pl, byte index) {
        if (pl == null) return;
        Message msg = null;
        try {
            msg = new Message(-86);
            msg.writer().writeByte(2);
            msg.writer().write(index);
            pl.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui removeItemTrade cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void closeTab(Player player1, Player player2) {
        Message msg = null;
        try {
            msg = new Message(-86);
            msg.writer().writeByte(7);
            if (player1 != null) {
                player1.sendMessage(msg);
            }
            if (player2 != null) {
                player2.sendMessage(msg);
            }
        } catch (Exception e) {
            log.warn("Loi gui closeTab giao dich", e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendLockTrade(Player receiver, int goldTrade, List<Item> itemsTrade) {
        if (receiver == null || receiver.getSession() == null) return;
        Message msg = null;
        try {
            msg = new Message(-86);
            msg.writer().writeByte(6);
            msg.writer().writeInt(goldTrade);
            msg.writer().writeByte(itemsTrade.size());
            for (Item item : itemsTrade) {
                msg.writer().writeShort(item.template.id);
                if (receiver.getSession().version < 222) {
                    msg.writer().writeByte(item.quantity > Byte.MAX_VALUE ? Byte.MAX_VALUE : item.quantity);
                } else {
                    msg.writer().writeInt(item.quantity);
                }
                msg.writer().writeByte(item.itemOptions.size());
                for (Item.ItemOption io : item.itemOptions) {
                    msg.writer().writeByte(io.optionTemplate.id);
                    msg.writer().writeShort(io.param);
                }
            }
            receiver.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendLockTrade cho player {}", receiver.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendInviteTrade(Player plInvite, Player plReceive) {
        if (plInvite == null || plReceive == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-86);
            msg.writer().writeByte(0);
            msg.writer().writeInt((int) plInvite.id);
            plReceive.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendInviteTrade cho player {}", plReceive.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
