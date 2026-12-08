package nro.services;

import nro.models.player.Player;
import nro.protocol.presenter.EffectPresenter;

/**
 * Service chuyên trách gửi các Gói tin Hiệu ứng, Pet theo sau, Cải trang, Chibi và Huy hiệu
 * Tách độc lập từ Service.java - Chuẩn hóa các gói tin cmd 24, 31, -128
 */
public class EffectService {

    private EffectService() {
    }

    private static final class Holder {
        private static final EffectService INSTANCE = new EffectService();
    }

    public static EffectService gI() {
        return Holder.INSTANCE;
    }

    public void sendPetFollow(Player player, short smallId) {
        EffectPresenter.gI().sendPetFollow(player, smallId);
    }

    public void sendBadgesPlayer(Player player, int sec, int idImg) {
        EffectPresenter.gI().sendBadgesPlayer(player, sec, idImg);
    }

    public void sendChibi(Player player) {
        if (player == null || player.effectSkill == null) return;
        short smallId = (short) (player.effectSkill.isChibi ? player.typeChibi + 5000 : 0);
        if (!player.effectSkill.isChibi) {
            sendPetFollow(player, smallId);
            return;
        }
        EffectPresenter.gI().sendChibi(player, smallId);
    }

    public void sendChibiFollowToMe(Player me, Player pl) {
        if (me == null || pl == null || pl.effectSkill == null) return;
        short smallId = (short) (pl.effectSkill.isChibi ? pl.typeChibi + 5000 : 0);
        EffectPresenter.gI().sendChibiFollowToMe(me, pl, smallId);
    }

    public void sendHaveChibiFollowToAllMap(Player pl) {
        if (pl != null && pl.zone != null) {
            for (Player plMap : pl.zone.getPlayers()) {
                if (plMap != null && plMap.isPl()) {
                    sendChibiFollowToMe(plMap, pl);
                }
            }
        }
    }

    public void sendEffPlayer(Player pl, Player plReceive, int idEff, int layer, int loop, int loopCount) {
        EffectPresenter.gI().sendEffPlayer(pl, plReceive, idEff, layer, loop, loopCount);
    }

    public void sendEffAllPlayer(Player pl, int idEff, int layer, int loop, int loopCount) {
        EffectPresenter.gI().sendEffAllPlayer(pl, idEff, layer, loop, loopCount);
    }

    public void sendEffCaiTrang(Player pl, int costumeId) {
        if (pl == null || pl.zone == null) return;
        int headEffId = -1;
        int bodyEffId = -1;
        int legEffId = -1;

        if (costumeId == 1794) {
            headEffId = 281;
            bodyEffId = 282;
            legEffId = 283;
        } else {
            return;
        }

        int[] effIds = {headEffId, bodyEffId, legEffId};
        for (int i = 0; i < effIds.length; i++) {
            if (effIds[i] == -1) continue;
            EffectPresenter.gI().sendEffAllPlayer(pl, effIds[i], i, 0, 0);
        }
    }

    public void removeEffAllPlayer(Player pl) {
        EffectPresenter.gI().removeEffAllPlayer(pl);
    }

    public void removeEffPlayer(Player pl, int idEff) {
        EffectPresenter.gI().removeEffPlayer(pl, idEff);
    }

    public void sendEffPlayer(Player pl) {
        if (pl == null || !pl.isPl() || pl.setClothes == null) return;
        if (pl.setClothes.songoku >= 5
                || pl.setClothes.kaioken >= 5
                || pl.setClothes.kirin >= 5
                || pl.setClothes.thienXinHang >= 5) {
            sendEffAllPlayer(pl, 1200, 1, -1, 1);
        } else if (pl.setClothes.ocTieu >= 5
                || pl.setClothes.pikkoroDaimao >= 5
                || pl.setClothes.picolo >= 5) {
            sendEffAllPlayer(pl, 10277, 1, -1, 1);
        } else if (pl.setClothes.thanVuTruKaio >= 5) {
            sendEffAllPlayer(pl, 10277, 1, -1, 1);
            sendEffAllPlayer(pl, 5017, 1, -1, 1);
        } else if (pl.setClothes.kakarot >= 5
                || pl.setClothes.nappa >= 5
                || pl.setClothes.cadic >= 5) {
            sendEffAllPlayer(pl, 1202, 1, -1, 1);
        }
    }
}
