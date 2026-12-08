package nro.protocol.presenter;

import java.util.List;
import java.util.function.Function;
import nro.models.player.Player;
import nro.network.Message;
import nro.repositories.PlayerRepository;
import nro.systems.matches.TOP;
import nro.models.super_rank.SuperRankBuilder;
import nro.utils.Util;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Presenter đóng gói và gửi các gói tin Bảng Xếp Hạng (cmd -96).
 */
public final class RankPresenter {

    private static final Logger log = LoggerFactory.getLogger(RankPresenter.class);

    private RankPresenter() {
    }

    private static void writeTopPlayerRecord(Message msg, Player viewer, int rank, Player pl, String info1, String info2) throws Exception {
        msg.writer().writeInt(rank);
        msg.writer().writeInt((int) pl.id);
        msg.writer().writeShort(pl.getHead());
        if (viewer.getSession() != null && viewer.getSession().version > 214) {
            msg.writer().writeShort(-1);
        }
        msg.writer().writeShort(pl.getBody());
        msg.writer().writeShort(pl.getLeg());
        msg.writer().writeUTF(pl.name);
        msg.writer().writeUTF(info1);
        msg.writer().writeUTF(info2);
    }

    public static void sendTopList(Player player, List<TOP> tops) {
        if (player == null || tops == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-96);
            msg.writer().writeByte(0);
            msg.writer().writeUTF("Bảng Xếp Hạng");
            msg.writer().writeByte(tops.size());

            int rank = 1;
            for (TOP top : tops) {
                Player pl = PlayerRepository.loadById(top.getId_player());
                if (pl == null) {
                    continue;
                }
                writeTopPlayerRecord(msg, player, rank++, pl, top.getInfo1(), top.getInfo2());
            }

            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui BXH cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void sendClanTopList(Player player, String title, List<Player> list, int type) {
        if (player == null || list == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-96);
            msg.writer().writeByte(0);
            msg.writer().writeUTF(title);
            msg.writer().writeByte(list.size());

            for (int i = 0; i < list.size(); i++) {
                Player pl = list.get(i);
                msg.writer().writeInt(i + 1);
                msg.writer().writeInt((int) pl.id);
                msg.writer().writeShort(pl.getHead());
                if (player.getSession() != null && player.getSession().version > 214) {
                    msg.writer().writeShort(-1);
                }
                msg.writer().writeShort(pl.getBody());
                msg.writer().writeShort(pl.getLeg());
                msg.writer().writeUTF(pl.nameClan);

                String info1;
                String info2;
                if (type == 1) { // BDKB
                    info1 = "Lv: " + pl.levelBDKBDone + " (" + Util.convertSecondsToTime(pl.lastTimeUpdateTopBDKB) + ")";
                    info2 = "Bang chủ " + pl.name + "\n[" + Util.convertMilliseconds(pl.timeBDKBDone) + "]";
                } else if (type == 2) { // MyClan BDKB
                    info1 = "Lv: " + pl.levelBDKBDone + " (" + Util.convertSecondsToTime(pl.lastTimeUpdateTopBDKB) + ")";
                    info2 = "Bang chủ: " + pl.name + "\n[" + Util.convertMilliseconds(pl.timeBDKBDone) + "]";
                } else if (type == 3) { // KhiGas
                    info1 = "Lv: " + pl.levelKhiGasDone + " (" + Util.convertSecondsToTime(pl.lastTimeUpdateTopKhiGas) + ")";
                    info2 = "Bang chủ " + pl.name + "\n[" + Util.convertMilliseconds(pl.timeKhiGasDone) + "]";
                } else { // CDRD
                    info1 = "Lv: " + pl.levelCDRDDone + " (" + Util.convertSecondsToTime(pl.lastTimeUpdateTopCDRD) + ")";
                    info2 = "Bang chủ " + pl.name + "\n[" + Util.convertMilliseconds(pl.timeCDRDDone) + "]";
                }

                msg.writer().writeUTF(info1);
                msg.writer().writeUTF(info2);
            }

            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui BXH cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public static void sendSuperRankTopList(Player player, List<SuperRankBuilder> list, Function<SuperRankBuilder, String> statusProvider) {
        if (player == null || list == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-96);
            msg.writer().writeByte(0);
            msg.writer().writeUTF("Top 100 Cao Thủ");
            msg.writer().writeByte(list.size());
            for (int i = 0; i < list.size(); i++) {
                SuperRankBuilder sb = list.get(i);
                msg.writer().writeInt(sb.getRank());
                msg.writer().writeInt((int) sb.getId());
                msg.writer().writeShort(sb.getHead());
                if (214 < player.getSession().version) {
                    msg.writer().writeShort(-1);
                }
                msg.writer().writeShort(sb.getBody());
                msg.writer().writeShort(sb.getLeg());
                msg.writer().writeUTF(sb.getName());
                msg.writer().writeUTF(statusProvider.apply(sb));
                msg.writer().writeUTF(sb.getInfo());
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui BXH SuperRank cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
