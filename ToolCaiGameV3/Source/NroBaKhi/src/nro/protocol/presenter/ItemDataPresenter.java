package nro.protocol.presenter;

import nro.data.DataGame;
import nro.models.player.system.Template;
import nro.models.player.system.Template.ArrHead2Frames;
import nro.models.player.system.Template.ItemOptionTemplate;
import nro.network.Message;
import nro.network.MySession;
import nro.server.Manager;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Presenter chịu trách nhiệm đóng gói các gói tin đồng bộ ItemTemplate & OptionTemplate (cmd -28 sub 8).
 */
public final class ItemDataPresenter {

    private static final Logger log = LoggerFactory.getLogger(ItemDataPresenter.class);

    private ItemDataPresenter() {
    }

    private static final class Holder {
        private static final ItemDataPresenter INSTANCE = new ItemDataPresenter();
    }

    public static ItemDataPresenter gI() {
        return Holder.INSTANCE;
    }

    public void updateItem(MySession session) {
        updateItemOptionTemplate(session);
        updateItemArrHead2FTemplate(session);
        updateItemTemplate(session, 750);
        updateItemTemplate(session, 750, Manager.ITEM_TEMPLATES.size());
    }

    public void updateItemOptionTemplate(MySession session) {
        Message msg = null;
        try {
            msg = new Message(-28);
            msg.writer().writeByte(8);
            msg.writer().writeByte(DataGame.vsItem);
            msg.writer().writeByte(0);
            msg.writer().writeByte(Manager.ITEM_OPTION_TEMPLATES.size());
            for (ItemOptionTemplate io : Manager.ITEM_OPTION_TEMPLATES) {
                msg.writer().writeUTF(io.name);
                msg.writer().writeByte(io.type);
            }
            session.doSendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi cap nhat du lieu ItemData cho session {}", session != null ? session.getIP() : "unknown", e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void updateItemTemplate(MySession session, int count) {
        Message msg = null;
        try {
            msg = new Message(-28);
            msg.writer().writeByte(8);
            msg.writer().writeByte(DataGame.vsItem);
            msg.writer().writeByte(1);
            msg.writer().writeShort(count);
            for (int i = 0; i < count; i++) {
                Template.ItemTemplate itemTemplate = Manager.ITEM_TEMPLATES.get(i);
                msg.writer().writeByte(itemTemplate.type);
                msg.writer().writeByte(itemTemplate.gender);
                msg.writer().writeUTF(itemTemplate.name);
                msg.writer().writeUTF(itemTemplate.description);
                msg.writer().writeByte(itemTemplate.level);
                msg.writer().writeInt(itemTemplate.strRequire);
                msg.writer().writeShort(itemTemplate.iconID);
                msg.writer().writeShort(itemTemplate.part);
                msg.writer().writeBoolean(itemTemplate.isUpToUp);
            }
            session.doSendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi cap nhat du lieu ItemData cho session {}", session != null ? session.getIP() : "unknown", e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void updateItemTemplate(MySession session, int start, int end) {
        Message msg = null;
        try {
            msg = new Message(-28);
            msg.writer().writeByte(8);
            msg.writer().writeByte(DataGame.vsItem);
            msg.writer().writeByte(2);
            msg.writer().writeShort(start);
            msg.writer().writeShort(end);
            for (int i = start; i < end; i++) {
                Template.ItemTemplate itemTemplate = Manager.ITEM_TEMPLATES.get(i);
                msg.writer().writeByte(itemTemplate.type);
                msg.writer().writeByte(itemTemplate.gender);
                msg.writer().writeUTF(itemTemplate.name);
                msg.writer().writeUTF(itemTemplate.description);
                msg.writer().writeByte(itemTemplate.level);
                msg.writer().writeInt(itemTemplate.strRequire);
                msg.writer().writeShort(itemTemplate.iconID);
                msg.writer().writeShort(itemTemplate.part);
                msg.writer().writeBoolean(itemTemplate.isUpToUp);
            }
            session.doSendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi cap nhat du lieu ItemData cho session {}", session != null ? session.getIP() : "unknown", e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void updateItemArrHead2FTemplate(MySession session) {
        Message msg = null;
        try {
            msg = new Message(-28);
            msg.writer().writeByte(8);
            msg.writer().writeByte(DataGame.vsItem);
            msg.writer().writeByte(100);
            msg.writer().writeShort(Manager.ARR_HEAD_2_FRAMES.size());
            for (ArrHead2Frames io : Manager.ARR_HEAD_2_FRAMES) {
                msg.writer().writeByte(io.frames.size());
                for (int i : io.frames) {
                    msg.writer().writeShort(i);
                }
            }
            session.doSendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi cap nhat du lieu ItemData cho session {}", session != null ? session.getIP() : "unknown", e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
