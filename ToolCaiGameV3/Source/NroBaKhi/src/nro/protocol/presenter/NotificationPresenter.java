package nro.protocol.presenter;

import java.io.IOException;
import java.util.List;
import nro.models.player.Player;
import nro.network.Message;
import nro.network.MySession;
import nro.server.Client;
import nro.services.PlayerService;
import nro.services.Service;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Presenter responsible for serializing and dispatching system notifications,
 * alerts, dialog messages, and login wait packets to clients.
 *
 * @author By Antigravity
 */
public final class NotificationPresenter {

    private static final Logger log = LoggerFactory.getLogger(NotificationPresenter.class);
    private static final NotificationPresenter INSTANCE = new NotificationPresenter();

    private NotificationPresenter() {
    }

    public static NotificationPresenter gI() {
        return INSTANCE;
    }

    /**
     * Sends an ephemeral notification toast (-25) to a single player.
     */
    public void sendThongBao(Player pl, String thongBao) {
        if (pl == null || thongBao == null) {
            return;
        }
        Message msg;
        try {
            msg = new Message(-25);
            msg.writer().writeUTF(thongBao);
            pl.sendMessage(msg);
            msg.cleanup();
        } catch (Exception e) {
            log.warn("Loi gui thong bao (-25) cho player {}", pl.id, e);
        }
    }

    /**
     * Sends an ephemeral notification toast (-25) to a list of players.
     */
    public void sendThongBao(List<Player> players, String thongBao) {
        if (players == null || thongBao == null) {
            return;
        }
        for (int i = 0; i < players.size(); i++) {
            Player pl = players.get(i);
            if (pl != null) {
                sendThongBao(pl, thongBao);
            }
        }
    }

    /**
     * Broadcasts a notification toast (-25) to all connected players.
     */
    public void sendThongBaoAllPlayer(String thongBao) {
        if (thongBao == null) {
            return;
        }
        Message msg;
        try {
            msg = new Message(-25);
            msg.writer().writeUTF(thongBao);
            PlayerService.gI().sendMessageAllPlayer(msg);
            msg.cleanup();
        } catch (Exception e) {
            log.warn("Loi gui thong bao toan server (-25)", e);
        }
    }

    /**
     * Broadcasts a notification toast (-25) to all connected players except the sender.
     */
    public void sendThongBaoToAnotherNotMe(Player me, String text) {
        if (text == null) {
            return;
        }
        List<Player> players = Client.gI().getPlayers();
        for (int i = 0; i < players.size(); i++) {
            Player pl = players.get(i);
            if (pl != null && !pl.equals(me)) {
                sendThongBao(pl, text);
            }
        }
    }

    /**
     * Sends a modal confirmation dialog (-26) to a player.
     */
    public void sendThongBaoOK(Player pl, String text) {
        if (pl == null || text == null || pl.isPet || pl.isNewPet) {
            return;
        }
        Message msg;
        try {
            msg = new Message(-26);
            msg.writer().writeUTF(text);
            pl.sendMessage(msg);
            msg.cleanup();
        } catch (Exception e) {
            log.warn("Loi gui hop thoai (-26) cho player {}", pl.id, e);
        }
    }

    /**
     * Sends a modal confirmation dialog (-26) to an active session.
     */
    public void sendThongBaoOK(MySession session, String text) {
        if (session == null || text == null) {
            return;
        }
        Message msg;
        try {
            msg = new Message(-26);
            msg.writer().writeUTF(text);
            session.sendMessage(msg);
            msg.cleanup();
        } catch (Exception e) {
            log.warn("Loi gui hop thoai (-26) cho session {}", session.getIP(), e);
        }
    }

    /**
     * Sends a big notification box (-70) with an icon.
     */
    public void sendBigMessage(Player player, int iconId, String text) {
        if (player == null || text == null) {
            return;
        }
        try {
            Message msg = new Message(-70);
            msg.writer().writeShort(iconId);
            msg.writer().writeUTF(text);
            msg.writer().writeByte(0);
            player.sendMessage(msg);
            msg.cleanup();
        } catch (IOException e) {
            log.warn("Loi gui bang thong bao (-70) cho player {}", player.id, e);
        }
    }

    /**
     * Sends an admin announcement box (-70) with default admin icon 1139.
     */
    public void sendThongBaoFromAdmin(Player player, String text) {
        sendBigMessage(player, 1139, text);
    }

    /**
     * Sends a queue wait time notification (122) before login.
     */
    public void sendWaitToLogin(MySession session, int secondsWait) {
        if (session == null) {
            return;
        }
        Message msg;
        try {
            msg = new Message(122);
            msg.writer().writeShort(secondsWait);
            session.sendMessage(msg);
            msg.cleanup();
        } catch (Exception e) {
            log.warn("Loi gui thong bao cho dang nhap (122) cho session {}", session.getIP(), e);
        }
    }

    public void showYourNumber(Player player, String number, String result, String finish, int type) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-126);
            msg.writer().writeByte(type);
            if (type == 0) {
                msg.writer().writeUTF(number);
            } else if (type == 1) {
                msg.writer().writeByte(type);
                msg.writer().writeUTF(result);
                msg.writer().writeUTF(finish);
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui showYourNumber (-126) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void closePanel(Player pl) {
        if (pl == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-86);
            msg.writer().writeByte(7);
            pl.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui ClosePanel (-86) cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void hideWaitDialog(Player pl) {
        if (pl == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-99);
            msg.writer().writeByte(-1);
            pl.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui hideWaitDialog (-99) cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public Message showInputText(String title, int maxLength) throws IOException {
        Message msg = new Message(-71);
        msg.writer().writeUTF(title);
        msg.writer().writeShort(maxLength);
        return msg;
    }

    public void sendHideNpc(Player player, int npcId, boolean isHide) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-73);
            msg.writer().writeByte(npcId);
            msg.writer().writeByte(isHide ? 0 : 1);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendHideNpc (-73) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendLoginFail(MySession session, boolean isLoggingIn) {
        if (session == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-102);
            msg.writer().writeByte(isLoggingIn ? 1 : 0);
            session.doSendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendLoginFail (-102) cho session {}", session.getIP(), e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendServerAlert(Player player, String text) {
        if (player == null || text == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(94);
            msg.writer().writeUTF(text);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendServerAlert (94) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public Message messageNotLogin(byte command) throws IOException {
        Message ms = new Message(-29);
        ms.writer().writeByte(command);
        return ms;
    }

    public Message messageNotMap(byte command) throws IOException {
        Message ms = new Message(-28);
        ms.writer().writeByte(command);
        return ms;
    }

    public Message messageSubCommand(byte command) throws IOException {
        Message ms = new Message(-30);
        ms.writer().writeByte(command);
        return ms;
    }

    public Message messageReadOpt(byte command) throws IOException {
        Message ms = new Message(24);
        ms.writer().writeByte(command);
        return ms;
    }

    public void sendMessageServer(String data) {
        Message msg = null;
        try {
            msg = messageReadOpt((byte) 4);
            msg.writer().writeUTF(data);
            Service.gI().sendMessAllPlayer(msg);
        } catch (Exception e) {
            log.warn("Loi sendMessageServer", e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendServerThongBao(String text) {
        Message msg = null;
        try {
            msg = new Message(93);
            msg.writer().writeUTF(text);
            Service.gI().sendMessAllPlayer(msg);
        } catch (Exception e) {
            log.warn("Loi sendServerThongBao", e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendNotifyTab(Player player, java.util.List<String> notifies) {
        if (player == null || notifies == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(50);
            msg.writer().writeByte(10);
            for (int i = 0; i < notifies.size(); i++) {
                String[] arr = notifies.get(i).split("<>");
                msg.writer().writeShort(i);
                msg.writer().writeUTF(arr[0]);
                msg.writer().writeUTF(arr[1]);
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi sendNotifyTab cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
