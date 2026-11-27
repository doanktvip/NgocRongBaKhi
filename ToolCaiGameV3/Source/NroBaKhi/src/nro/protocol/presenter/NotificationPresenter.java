package nro.protocol.presenter;

import java.io.IOException;
import java.util.List;
import nro.models.player.Player;
import nro.network.Message;
import nro.network.MySession;
import nro.server.Client;
import nro.services.PlayerService;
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
}
