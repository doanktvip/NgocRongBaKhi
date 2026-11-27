package nro.network.packet;

import nro.models.map.ItemMap;
import nro.models.map.Zone;
import nro.network.Message;
import nro.models.player.Player;
import nro.services.Service;
import nro.utils.Logger;

/**
 * Quản lý các gói tin mạng liên quan đến vật phẩm trên bản đồ (ItemMap):
 * - cmd 68: Rớt vật phẩm xuống map (cho toàn zone hoặc riêng 1 player).
 * - cmd -19: Thông báo người chơi khác nhặt vật phẩm.
 * - cmd -21: Vật phẩm biến mất khỏi bản đồ (hết hạn hoặc bị nhặt).
 */
public class ItemMapPacket {

    private ItemMapPacket() {
    }

    private static final class Holder {
        private static final ItemMapPacket INSTANCE = new ItemMapPacket();
    }

    public static ItemMapPacket gI() {
        return Holder.INSTANCE;
    }

    /**
     * Gửi gói tin rớt vật phẩm xuống map cho toàn bộ người chơi trong khu vực (cmd 68)
     *
     * @param zone Khu vực chứa vật phẩm
     * @param item Thực thể vật phẩm trên map
     */
    public void dropItemMap(Zone zone, ItemMap item) {
        if (zone == null || item == null || item.itemTemplate == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(68);
            msg.writer().writeShort(item.itemMapId);
            msg.writer().writeShort(item.itemTemplate.id);
            msg.writer().writeShort(item.x);
            msg.writer().writeShort(item.y);
            msg.writer().writeInt((int) item.playerId);
            if (item.playerId == -2) {
                msg.writer().writeShort(200);
            }
            Service.gI().sendMessAllPlayerInMap(zone, msg);
        } catch (Exception e) {
            Logger.logException(ItemMapPacket.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    /**
     * Gửi gói tin rớt vật phẩm riêng cho 1 người chơi nhìn thấy (cmd 68)
     *
     * @param player Người chơi nhận gói tin
     * @param item Thực thể vật phẩm trên map
     */
    public void dropItemMapForMe(Player player, ItemMap item) {
        if (player == null || item == null || item.itemTemplate == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(68);
            msg.writer().writeShort(item.itemMapId);
            msg.writer().writeShort(item.itemTemplate.id);
            msg.writer().writeShort(item.x);
            msg.writer().writeShort(item.y);
            msg.writer().writeInt((int) item.playerId);
            if (item.playerId == -2) {
                msg.writer().writeShort(200);
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            Logger.logException(ItemMapPacket.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    /**
     * Gửi gói tin thông báo người khác trong map đã nhặt vật phẩm (cmd -19)
     *
     * @param player Người chơi vừa nhặt
     * @param itemMapId ID vật phẩm trên map
     */
    public void sendToAntherMePickItem(Player player, int itemMapId) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-19);
            msg.writer().writeShort(itemMapId);
            msg.writer().writeInt((int) player.id);
            Service.gI().sendMessAnotherNotMeInMap(player, msg);
        } catch (Exception e) {
            Logger.logException(ItemMapPacket.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    /**
     * Gửi gói tin vật phẩm biến mất khỏi bản đồ (cmd -21)
     *
     * @param itemMap Thực thể vật phẩm trên map
     */
    public void sendItemMapDisappear(ItemMap itemMap) {
        if (itemMap == null || itemMap.zone == null) {
            return;
        }
        sendItemMapDisappear(itemMap.zone, itemMap.itemMapId);
    }

    /**
     * Gửi gói tin vật phẩm biến mất khỏi bản đồ theo zone và ID (cmd -21)
     *
     * @param zone Khu vực chứa vật phẩm
     * @param itemMapId ID vật phẩm trên map
     */
    public void sendItemMapDisappear(Zone zone, int itemMapId) {
        if (zone == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-21);
            msg.writer().writeShort(itemMapId);
            Service.gI().sendMessAllPlayerInMap(zone, msg);
        } catch (Exception e) {
            Logger.logException(ItemMapPacket.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
