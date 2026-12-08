package nro.protocol.presenter;

import nro.models.player.Player;
import nro.network.Message;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Presenter chịu trách nhiệm đóng gói các gói tin Cửa hàng / Bán đồ (cmd -44, 7).
 */
public final class ShopPresenter {

    private static final Logger log = LoggerFactory.getLogger(ShopPresenter.class);

    private ShopPresenter() {
    }

    private static final class Holder {
        private static final ShopPresenter INSTANCE = new ShopPresenter();
    }

    public static ShopPresenter gI() {
        return Holder.INSTANCE;
    }

    public void sendSellConfirm(Player pl, byte where, short index, String text) {
        if (pl == null) return;
        Message msg = null;
        try {
            msg = new Message(7);
            msg.writer().writeByte(where);
            msg.writer().writeShort(index);
            msg.writer().writeUTF(text);
            pl.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui xac nhan ban item (7) cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
