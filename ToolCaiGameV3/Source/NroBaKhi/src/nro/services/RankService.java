package nro.services;

import nro.protocol.presenter.RankPresenter;
import nro.repositories.PlayerRepository;
import nro.models.player.Player;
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

    public void showListTop(Player player, List<TOP> tops) {
        RankPresenter.sendTopList(player, tops);
    }

    public void showListTopByGender(Player player, List<TOP> tops, int gender) {
        if (player == null || tops == null) {
            return;
        }
        List<TOP> filteredTops = new ArrayList<>();
        for (TOP top : tops) {
            Player pl = PlayerRepository.loadById(top.getId_player());
            if (pl != null && pl.gender == gender) {
                filteredTops.add(top);
            }
        }
        RankPresenter.sendTopList(player, filteredTops);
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
        RankPresenter.sendClanTopList(player, title, list, type);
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
