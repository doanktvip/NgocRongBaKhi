package nro.services;

import nro.repositories.PlayerRepository;
import nro.models.player.Player;
import nro.network.Message;
import nro.server.managers.MyClanTopBanDoKhoBau;
import nro.server.managers.TopBanDoKhoBau;
import nro.server.managers.TopConDuongRanDoc;
import nro.server.managers.TopKhiGasHuyDiet;
import nro.systems.matches.TOP;
import nro.utils.Util;

import java.util.ArrayList;
import java.util.List;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Service chuyên trách Bảng Xếp Hạng (Leaderboards)
 * Tách độc lập từ Service.java - Triệt tiêu trùng lặp đóng gói gói tin cmd -96
 */
public class RankService {

    private static final Logger log = LoggerFactory.getLogger(RankService.class);

    private RankService() {
    }

    private static final class Holder {
        private static final RankService INSTANCE = new RankService();
    }

    public static RankService gI() {
        return Holder.INSTANCE;
    }

    private void writeTopPlayerRecord(Message msg, Player viewer, int rank, Player pl, String info1, String info2) throws Exception {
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

    public void showListTop(Player player, List<TOP> tops) {
        if (player == null || tops == null) return;
        try {
            Message msg = new Message(-96);
            msg.writer().writeByte(0);
            msg.writer().writeUTF("Bảng Xếp Hạng");
            msg.writer().writeByte(tops.size());

            int rank = 1;
            for (TOP top : tops) {
                Player pl = PlayerRepository.loadById(top.getId_player());
                if (pl == null) continue;
                writeTopPlayerRecord(msg, player, rank++, pl, top.getInfo1(), top.getInfo2());
            }

            player.sendMessage(msg);
            msg.cleanup();
        } catch (Exception e) {
            log.warn("Loi gui BXH cho player {}", player.id, e);
        }
    }

    public void showListTopByGender(Player player, List<TOP> tops, int gender) {
        if (player == null || tops == null) return;
        try {
            List<TOP> filteredTops = new ArrayList<>();
            for (TOP top : tops) {
                Player pl = PlayerRepository.loadById(top.getId_player());
                if (pl != null && pl.gender == gender) {
                    filteredTops.add(top);
                }
            }

            Message msg = new Message(-96);
            msg.writer().writeByte(0);
            msg.writer().writeUTF("Bảng Xếp Hạng");
            msg.writer().writeByte(filteredTops.size());

            int rank = 1;
            for (TOP top : filteredTops) {
                Player pl = PlayerRepository.loadById(top.getId_player());
                if (pl == null) continue;
                writeTopPlayerRecord(msg, player, rank++, pl, top.getInfo1(), top.getInfo2());
            }

            player.sendMessage(msg);
            msg.cleanup();
        } catch (Exception e) {
            log.warn("Loi gui BXH cho player {}", player.id, e);
        }
    }

    public void showListTopTraiDat(Player player, List<TOP> tops) {
        showListTopByGender(player, tops, 0);
    }

    public void showListTopNamek(Player player, List<TOP> tops) {
        showListTopByGender(player, tops, 1);
    }

    public void showListTopXayda(Player player, List<TOP> tops) {
        showListTopByGender(player, tops, 2);
    }

    private void sendClanTopList(Player player, String title, List<Player> list, int type) {
        if (player == null || list == null) return;
        try {
            Message msg = new Message(-96);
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
            msg.cleanup();
        } catch (Exception e) {
            log.warn("Loi gui BXH cho player {}", player.id, e);
        }
    }

    public void showTopClanBDKB(Player player) {
        TopBanDoKhoBau.getInstance().load();
        sendClanTopList(player, "Top Bang Hội", TopBanDoKhoBau.getInstance().getList(), 1);
    }

    public void showMyTopClanBDKB(Player player) {
        if (player == null || player.clan == null || player.clan.getLeader() == null) return;
        MyClanTopBanDoKhoBau.getInstance().load2(player.clan.getLeader().id);
        sendClanTopList(player, "Thành tích bang", MyClanTopBanDoKhoBau.getInstance().getList(), 2);
    }

    public void showTopClanKhiGas(Player player) {
        TopKhiGasHuyDiet.getInstance().load();
        sendClanTopList(player, "Top Bang Hội", TopKhiGasHuyDiet.getInstance().getList(), 3);
    }

    public void showTopClanCDRD(Player player) {
        TopConDuongRanDoc.getInstance().load();
        sendClanTopList(player, "Top Bang Hội", TopConDuongRanDoc.getInstance().getList(), 4);
    }
}
