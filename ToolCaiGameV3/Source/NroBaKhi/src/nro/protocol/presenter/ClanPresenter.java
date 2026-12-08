package nro.protocol.presenter;

import java.util.List;
import java.util.List;
import nro.models.clan.Clan;
import nro.models.clan.ClanMember;
import nro.models.clan.ClanMessage;
import nro.models.player.Player;
import nro.network.Message;
import nro.server.Client;
import nro.services.Service;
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

    public void sendInviteClan(Player pl, String text, int clanId) {
        if (pl == null) return;
        Message msg = null;
        try {
            msg = new Message(-57);
            msg.writer().writeUTF(text);
            msg.writer().writeInt(clanId);
            msg.writer().writeInt(758435);
            pl.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendInviteClan (-57) cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendListClan(Player player, List<Clan> clans) {
        if (player == null || clans == null) return;
        Message msg = null;
        try {
            msg = new Message(-47);
            msg.writer().writeByte(clans.size());
            for (Clan clan : clans) {
                msg.writer().writeInt(clan.id);
                msg.writer().writeUTF(clan.name);
                msg.writer().writeUTF(clan.slogan);
                msg.writer().writeByte(clan.imgId);
                msg.writer().writeUTF(String.valueOf(clan.powerPoint));
                msg.writer().writeUTF(clan.getLeader().name);
                msg.writer().writeByte(clan.getCurrMembers());
                msg.writer().writeByte(clan.maxMember);
                msg.writer().writeInt(clan.createTime);
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendListClan (-47) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendListMemberClan(Player player, Clan clan) {
        if (player == null || clan == null) return;
        clan.reloadClanMember();
        Message msg = null;
        try {
            msg = new Message(-50);
            msg.writer().writeByte(clan.getCurrMembers());
            for (ClanMember cm : clan.getMembers()) {
                msg.writer().writeInt((int) cm.id);
                msg.writer().writeShort(cm.head);
                msg.writer().writeShort(-1);
                msg.writer().writeShort(cm.leg);
                msg.writer().writeShort(cm.body);
                msg.writer().writeUTF(cm.name);
                msg.writer().writeByte(cm.role);
                msg.writer().writeUTF(Util.numberToMoney(cm.powerPoint));
                msg.writer().writeInt(cm.donate);
                msg.writer().writeInt(cm.receiveDonate);
                msg.writer().writeInt(cm.clanPoint);
                msg.writer().writeInt(cm.joinTime);
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendListMemberClan (-50) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendMyClan(Player player) {
        if (player == null) return;
        Message msg = null;
        try {
            msg = new Message(-53);
            if (player.clan == null) {
                msg.writer().writeInt(-1);
            } else {
                msg.writer().writeInt(player.clan.id);
                msg.writer().writeUTF(player.clan.name);
                msg.writer().writeUTF(player.clan.slogan);
                msg.writer().writeByte(player.clan.imgId);
                msg.writer().writeUTF(String.valueOf(player.clan.powerPoint));
                msg.writer().writeUTF(player.clan.getLeader().name);
                msg.writer().writeByte(player.clan.getCurrMembers());
                msg.writer().writeByte(player.clan.maxMember);
                msg.writer().writeByte(player.clan.getRole(player));
                msg.writer().writeInt((int) player.clan.capsuleClan);
                msg.writer().writeByte(player.clan.level);
                for (ClanMember cm : player.clan.getMembers()) {
                    Player pl = Client.gI().getPlayer(cm.id);
                    if (pl != null) {
                        cm.powerPoint = pl.nPoint.power;
                    }
                    msg.writer().writeInt(cm.id);
                    msg.writer().writeShort(cm.head);
                    msg.writer().writeShort(-1);
                    msg.writer().writeShort(cm.leg);
                    msg.writer().writeShort(cm.body);
                    msg.writer().writeUTF(cm.name);
                    msg.writer().writeByte(cm.role);
                    msg.writer().writeUTF(Util.numberToMoney(cm.powerPoint));
                    msg.writer().writeInt(cm.donate);
                    msg.writer().writeInt(cm.receiveDonate);
                    msg.writer().writeInt(cm.clanPoint);
                    msg.writer().writeInt(cm.memberPoint);
                    msg.writer().writeInt(cm.joinTime);
                }
                List<ClanMessage> clanMessages = player.clan.getCurrClanMessages();
                msg.writer().writeByte(clanMessages.size());
                for (ClanMessage cmg : clanMessages) {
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
                        String text = cmg.text;
                        msg.writer().writeUTF(text == null ? "" : text);
                        msg.writer().writeByte(cmg.color);
                    } else if (cmg.type == 1) {
                        msg.writer().writeByte(cmg.receiveDonate);
                        msg.writer().writeByte(cmg.maxDonate);
                        msg.writer().writeByte(cmg.isNewMessage);
                    }
                }
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendMyClan (-53) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendClanId(Player player) {
        if (player == null) return;
        Message msg = null;
        try {
            msg = new Message(-61);
            msg.writer().writeInt((int) player.id);
            if (player.clan == null) {
                msg.writer().writeInt(-1);
            } else {
                msg.writer().writeInt(player.clan.id);
            }
            Service.gI().sendMessAllPlayerInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi gui sendClanId (-61) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
