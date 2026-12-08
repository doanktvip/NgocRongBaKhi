package nro.protocol.presenter;

import nro.models.player.Player;
import nro.network.Message;
import nro.services.ChatService;
import nro.services.Service;
import nro.utils.Logger;

/**
 * Presenter responsible for routing chat packets and speech bubble rendering.
 *
 * @author By Antigravity
 */
public final class ChatPresenter {

    private static final ChatPresenter INSTANCE = new ChatPresenter();

    private ChatPresenter() {
    }

    public static ChatPresenter gI() {
        return INSTANCE;
    }

    /**
     * Checks if text contains banned spam/abuse keywords.
     */
    public boolean isMessageContainsThang(String text) {
        return ChatService.gI().isMessageContainsThang(text);
    }

    /**
     * Dispatches a public speech bubble in the current zone.
     */
    public void chat(Player player, String text) {
        ChatService.gI().chat(player, text);
    }

    /**
     * Dispatches a private bubble visible only to the recipient.
     */
    public void chatJustForMe(Player me, Player plChat, String text) {
        ChatService.gI().chatJustForMe(me, plChat, text);
    }

    public void sendChatInMap(Player player, String text) {
        if (player == null || text == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(44);
            msg.writer().writeInt((int) player.id);
            msg.writer().writeUTF(text);
            Service.gI().sendMessAllPlayerInMap(player, msg);
        } catch (Exception e) {
            Logger.logException(ChatPresenter.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendChatJustForMe(Player me, Player plChat, String text) {
        if (me == null || plChat == null || text == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(44);
            msg.writer().writeInt((int) plChat.id);
            msg.writer().writeUTF(text);
            me.sendMessage(msg);
        } catch (Exception e) {
            Logger.logException(ChatPresenter.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public Message createPrivateChatMessage(Player sender, Player receiver, String text) throws Exception {
        Message msg = new Message(92);
        msg.writer().writeUTF(sender.name);
        msg.writer().writeUTF("|5|" + text);
        msg.writer().writeInt((int) sender.id);
        msg.writer().writeShort(sender.getHead());
        if (receiver.getSession() != null && receiver.getSession().version > 214) {
            msg.writer().writeShort(-1);
        }
        msg.writer().writeShort(sender.getBody());
        msg.writer().writeShort(sender.getFlagBag());
        msg.writer().writeShort(sender.getLeg());
        msg.writer().writeByte(1);
        return msg;
    }

    public void sendGlobalChatMessage(String playerName, String text, long playerId, short head, short body, short bag, short leg) {
        Message msg = null;
        try {
            msg = new Message(92);
            msg.writer().writeUTF(playerName);
            msg.writer().writeUTF("|5|" + text);
            msg.writer().writeInt((int) playerId);
            msg.writer().writeShort(head);
            msg.writer().writeShort(-1);
            msg.writer().writeShort(body);
            msg.writer().writeShort(bag);
            msg.writer().writeShort(leg);
            msg.writer().writeByte(0);
            Service.gI().sendMessAllPlayer(msg);
        } catch (Exception e) {
            Logger.logException(ChatPresenter.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
