package nro.services;

import nro.data.DataGame;
import nro.models.player.Player;
import nro.network.Message;
import nro.network.MySession;
import nro.repositories.AccountRepository;
import nro.server.Manager;
import nro.utils.Functions;
import nro.utils.Logger;

/**
 * Service chuyên trách hệ thống Chat (Chat Map, Chat Riêng, Lọc Spam)
 * Tách độc lập từ Service.java - Triệt tiêu trùng lặp đóng gói gói tin cmd 44 và cmd 92
 */
public class ChatService {

    private ChatService() {
    }

    private static final class Holder {
        private static final ChatService INSTANCE = new ChatService();
    }

    public static ChatService gI() {
        return Holder.INSTANCE;
    }

    public boolean isMessageContainsThang(String text) {
        return text != null && text.toLowerCase().contains("thang");
    }

    public void chat(Player player, String text) {
        if (player == null || text == null) return;
        String trimmed = text.trim();
        MySession session = player.getSession();
        if (session != null && trimmed.startsWith("pin ")) {
            String rawPin = trimmed.substring(4).trim();
            if (session.pinHash == null || session.pinHash.isEmpty()) {
                Service.gI().sendThongBao(player, "Tài khoản chưa cài đặt mã PIN trên Web.");
                return;
            }
            if (AccountRepository.gI().verifyPin(rawPin, session.pinHash)) {
                session.pinUnlocked = true;
                if (!session.isAdmin) {
                    AccountRepository.gI().updatePinUnlocked(session.userId, true);
                }
                Service.gI().sendThongBao(player, "Đã mở khóa mã PIN thành công!");
            } else {
                Service.gI().sendThongBao(player, "Mã PIN không chính xác.");
            }
            return;
        }
        if (session != null && trimmed.equalsIgnoreCase("khoapin")) {
            if (session.pinHash != null && !session.pinHash.isEmpty()) {
                session.pinUnlocked = false;
                if (!session.isAdmin) {
                    AccountRepository.gI().updatePinUnlocked(session.userId, false);
                }
                Service.gI().sendThongBao(player, "Đã khóa mã PIN.");
            }
            return;
        }
        if (text.equals("part")) {
            Manager.loadPart();
            DataGame.updateData(player.getSession());
            return;
        }
        if (isMessageContainsThang(text)) {
            player.setLastChatMessage(text);
        } else {
            Message msg = null;
            try {
                msg = new Message(44);
                msg.writer().writeInt((int) player.id);
                msg.writer().writeUTF(text);
                Service.gI().sendMessAllPlayerInMap(player, msg);
            } catch (Exception e) {
                Logger.logException(ChatService.class, e);
            } finally {
                if (msg != null) {
                    msg.cleanup();
                }
            }
        }
    }

    public void chatJustForMe(Player me, Player plChat, String text) {
        if (me == null || plChat == null || text == null) return;
        Message msg = null;
        try {
            msg = new Message(44);
            msg.writer().writeInt((int) plChat.id);
            msg.writer().writeUTF(text);
            me.sendMessage(msg);
        } catch (Exception e) {
            Logger.logException(ChatService.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    private Message createPrivateChatMessage(Player sender, Player receiver, String text) throws Exception {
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

    public void chatPrivate(Player plChat, Player plReceive, String text) {
        if (plChat == null || plReceive == null || text == null) return;
        if (Functions.isSpam(plChat.name, text)) {
            return;
        }
        try {
            // Gửi lại cho người gửi
            Message msgSender = createPrivateChatMessage(plChat, plChat, text);
            plChat.sendMessage(msgSender);
            msgSender.cleanup();

            // Gửi cho người nhận
            Message msgReceiver = createPrivateChatMessage(plChat, plReceive, text);
            plReceive.sendMessage(msgReceiver);
            msgReceiver.cleanup();
        } catch (Exception e) {
            e.printStackTrace();
        }
    }
}
