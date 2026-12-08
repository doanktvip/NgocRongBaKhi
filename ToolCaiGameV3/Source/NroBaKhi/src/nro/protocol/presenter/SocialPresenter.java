package nro.protocol.presenter;

import nro.models.player.Enemy;
import nro.models.player.Friend;
import nro.models.player.Player;
import nro.network.Message;
import nro.server.Client;
import nro.utils.Logger;
import nro.utils.Util;

/**
 * Presenter đóng gói và gửi các gói tin Bạn bè / Kẻ thù (cmd -80, -99).
 */
public final class SocialPresenter {

    private SocialPresenter() {
    }

    public static void sendFriendList(Player player, byte openListCmd) {
        Message msg = null;
        try {
            msg = new Message(-80);
            msg.writer().writeByte(openListCmd);
            msg.writer().writeByte(player.friends.size());
            for (Friend f : player.friends) {
                msg.writer().writeInt(f.id);
                msg.writer().writeShort(f.head);
                msg.writer().writeShort(-1);
                msg.writer().writeShort(f.body);
                msg.writer().writeShort(f.leg);
                msg.writer().writeByte(f.bag);
                msg.writer().writeUTF(f.name);
                msg.writer().writeBoolean(Client.gI().getPlayer((int) f.id) != null);
                msg.writer().writeUTF(Util.numberToMoney(f.power));
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            Logger.logException(SocialPresenter.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void sendEnemyList(Player player, byte openListCmd) {
        Message msg = null;
        try {
            msg = new Message(-99);
            msg.writer().writeByte(openListCmd);
            msg.writer().writeByte(player.enemies.size());
            for (Enemy e : player.enemies) {
                msg.writer().writeInt(e.id);
                msg.writer().writeShort(e.head);
                msg.writer().writeShort(-1);
                msg.writer().writeShort(e.body);
                msg.writer().writeShort(e.leg);
                msg.writer().writeShort(e.bag);
                msg.writer().writeUTF(e.name);
                msg.writer().writeUTF(Util.numberToMoney(e.power));
                msg.writer().writeBoolean(Client.gI().getPlayer((int) e.id) != null);
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            Logger.logException(SocialPresenter.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void sendRemoveFriend(Player player, byte removeFriendCmd, int friendId) {
        Message msg = null;
        try {
            msg = new Message(-80);
            msg.writer().writeByte(removeFriendCmd);
            msg.writer().writeInt(friendId);
            player.sendMessage(msg);
        } catch (Exception e) {
            Logger.logException(SocialPresenter.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
