package nro.protocol.presenter;

import nro.models.item.Item;
import nro.models.map.ItemMap;
import nro.models.map.Zone;
import nro.models.player.Player;
import nro.network.Message;
import nro.services.Service;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Presenter chịu trách nhiệm đóng gói và truyền tải các gói tin liên quan đến vật phẩm
 * rơi trên map và hành động nhặt vật phẩm (-19, 68).
 * Tách biệt hoàn toàn khỏi Service.java.
 */
public final class ItemMapPresenter {

    private static final Logger log = LoggerFactory.getLogger(ItemMapPresenter.class);
    private static final ItemMapPresenter INSTANCE = new ItemMapPresenter();

    private ItemMapPresenter() {
    }

    public static ItemMapPresenter gI() {
        return INSTANCE;
    }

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
            log.warn("Loi gui goi tin nhat do (-19) cua player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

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
            log.warn("Loi gui goi tin roi do (68) trong zone {}", zone.zoneId, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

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
            log.warn("Loi gui goi tin roi do rieng (68) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void dropSatellite(Player pl, Item item, Zone map, int x, int y) {
        if (pl == null || item == null || map == null) {
            return;
        }
        ItemMap itemMap = new ItemMap(map, item.template, item.quantity, x, y, pl.id);
        itemMap.options = item.itemOptions;
        if (pl.clan != null) {
            itemMap.clanId = pl.clan.id;
        }
        map.addItem(itemMap);
        Message msg = null;
        try {
            msg = new Message(68);
            msg.writer().writeShort(itemMap.itemMapId);
            msg.writer().writeShort(itemMap.itemTemplate.id);
            msg.writer().writeShort(itemMap.x);
            msg.writer().writeShort(itemMap.y);
            msg.writer().writeInt(-2);
            msg.writer().writeShort(200);
            Service.gI().sendMessAllPlayerInMap(map, msg);
        } catch (Exception e) {
            log.warn("Loi gui ve tinh roi (68) tren map {}", map.zoneId, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendPickItem(Player player, short itemMapId, String messageText, int quantity) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-20);
            msg.writer().writeShort(itemMapId);
            if (messageText != null) {
                msg.writer().writeUTF(messageText);
            }
            msg.writer().writeShort(quantity > Short.MAX_VALUE ? 9999 : quantity);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendPickItem (-20) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendItemMapDisappear(ItemMap itemMap) {
        if (itemMap == null || itemMap.zone == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-21);
            msg.writer().writeShort(itemMap.itemMapId);
            Service.gI().sendMessAllPlayerInMap(itemMap.zone, msg);
        } catch (Exception e) {
            log.warn("Loi gui sendItemMapDisappear (-21)", e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
