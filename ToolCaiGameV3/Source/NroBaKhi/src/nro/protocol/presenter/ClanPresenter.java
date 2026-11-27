package nro.protocol.presenter;

import java.util.List;
import nro.models.clan.ClanMessage;
import nro.models.player.Player;
import nro.network.Message;
import nro.utils.Util;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Presenter chịu trách nhiệm đóng gói toàn bộ các gói tin liên quan đến Bang Hội:
 * cmd -51: Tin nhắn bang hội (chat, xin đậu, thăng chức)
 */
public final class ClanPresenter {

    private static final Logger log = LoggerFactory.getLogger(ClanPresenter.class);
    private static final ClanPresenter INSTANCE = new ClanPresenter();

    private ClanPresenter() {
    }

    public static ClanPresenter gI() {
        return INSTANCE;
    }

    public void sendClanMessage(List<Player> members, ClanMessage cmg) {
        if (members == null || cmg == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-51);
            msg.writer().writeByte(cmg.type);
            msg.writer().writeInt(cmg.id);
            msg.writer().writeInt(cmg.playerId);
            if (cmg.type == 2) {
                msg.writer().writeUTF(cmg.playerName + " (" + Util.numberToMoney(cmg.playerPower) + ")");
            } else {
                msg.writer().writeUTF(cmg.playerName);
            }
            msg.writer().writeByte(cmg.role);
            msg.writer().writeInt(cmg.time);
            if (cmg.type == 0) {
                msg.writer().writeUTF(cmg.text);
                msg.writer().writeByte(cmg.color);
            } else if (cmg.type == 1) {
                msg.writer().writeByte(cmg.receiveDonate);
                msg.writer().writeByte(cmg.maxDonate);
                msg.writer().writeByte(cmg.isNewMessage);
            }
            for (Player pl : members) {
                if (pl != null && pl.session != null) {
                    pl.sendMessage(msg);
                }
            }
        } catch (Exception e) {
            log.warn("Loi gui tin nhan bang hoi cmgId={}", cmg.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
