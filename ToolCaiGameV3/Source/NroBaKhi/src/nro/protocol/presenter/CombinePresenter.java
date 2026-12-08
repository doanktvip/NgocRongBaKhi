package nro.protocol.presenter;

import nro.models.item.Item;
import nro.models.player.Player;
import nro.network.Message;
import nro.services.InventoryService;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Presenter chịu trách nhiệm đóng gói các gói tin đập đồ / nâng cấp trang bị (cmd -81).
 */
public final class CombinePresenter {

    private static final Logger log = LoggerFactory.getLogger(CombinePresenter.class);

    private CombinePresenter() {
    }

    private static final class Holder {
        private static final CombinePresenter INSTANCE = new CombinePresenter();
    }

    public static CombinePresenter gI() {
        return Holder.INSTANCE;
    }

    public void openTabCombine(Player player, byte openTabCmd, String infoText, String topText) {
        if (player == null) return;
        Message msg = null;
        try {
            msg = new Message(-81);
            msg.writer().writeByte(openTabCmd);
            msg.writer().writeUTF(infoText);
            msg.writer().writeUTF(topText);
            if (player.idMark != null && player.idMark.getNpcChose() != null) {
                msg.writer().writeShort(player.idMark.getNpcChose().tempId);
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi mo tab combine cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendAddItemCombine(Player player, int npcId, Item... items) {
        if (player == null) return;
        Message msg = null;
        try {
            msg = new Message(-81);
            msg.writer().writeByte(0);
            msg.writer().writeUTF("null");
            msg.writer().writeUTF("null");
            msg.writer().writeShort(npcId);
            player.sendMessage(msg);
            msg.cleanup();

            msg = new Message(-81);
            msg.writer().writeByte(1);
            msg.writer().writeByte(items.length);
            for (Item item : items) {
                msg.writer().writeByte(InventoryService.gI().getIndexItemBag(player, item));
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui danh sach item combine cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendEffectOpenItem(Player player, byte openItemCmd, short icon1, short icon2) {
        if (player == null) return;
        Message msg = null;
        try {
            msg = new Message(-81);
            msg.writer().writeByte(openItemCmd);
            msg.writer().writeShort(icon1);
            msg.writer().writeShort(icon2);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui hieu ung mo item combine cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendEffectCombineItem(Player player, byte type, short icon1, short icon2) {
        if (player == null) return;
        Message msg = null;
        try {
            msg = new Message(-81);
            msg.writer().writeByte(type);
            switch (type) {
                case 0:
                    msg.writer().writeUTF("");
                    msg.writer().writeUTF("");
                    break;
                case 1:
                    msg.writer().writeByte(0);
                    msg.writer().writeByte(-1);
                    break;
                case 2:
                case 3:
                    break;
                case 4:
                    msg.writer().writeShort(icon1);
                    break;
                case 5:
                    msg.writer().writeShort(icon1);
                    break;
                case 6:
                    msg.writer().writeShort(icon1);
                    msg.writer().writeShort(icon2);
                    break;
                case 7:
                    msg.writer().writeShort(icon1);
                    break;
                case 8:
                    break;
            }
            msg.writer().writeShort(-1);
            msg.writer().writeShort(-1);
            msg.writer().writeShort(-1);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui hieu ung combine cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendEffSuccessVip(Player player, int iconID) {
        if (player == null) return;
        Message msg = null;
        try {
            msg = new Message(-81);
            msg.writer().writeByte(7);
            msg.writer().writeShort(iconID);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui hieu ung combine VIP cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendSimpleCombineAction(Player player, byte actionCmd) {
        if (player == null) return;
        Message msg = null;
        try {
            msg = new Message(-81);
            msg.writer().writeByte(actionCmd);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui combine action {} cho player {}", actionCmd, player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void reOpenItemCombine(Player player, byte reopenCmd) {
        if (player == null || player.combineNew == null) return;
        Message msg = null;
        try {
            msg = new Message(-81);
            msg.writer().writeByte(reopenCmd);
            msg.writer().writeByte(player.combineNew.itemsCombine.size());
            for (Item it : player.combineNew.itemsCombine) {
                for (int j = 0; j < player.inventory.itemsBag.size(); j++) {
                    if (it == player.inventory.itemsBag.get(j)) {
                        msg.writer().writeByte(j);
                    }
                }
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi mo lai tab combine cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendEffectCombineDB(Player player, byte dbCmd, short icon) {
        if (player == null) return;
        Message msg = null;
        try {
            msg = new Message(-81);
            msg.writer().writeByte(dbCmd);
            msg.writer().writeShort(icon);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui hieu ung combine DB cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
