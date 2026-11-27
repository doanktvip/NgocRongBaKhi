package nro.services;

import nro.models.player.Player;
import nro.network.Message;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Service chuyên trách gửi các Gói tin Hiệu ứng, Pet theo sau, Cải trang, Chibi và Huy hiệu
 * Tách độc lập từ Service.java - Chuẩn hóa các gói tin cmd 24, 31, -128
 */
public class EffectService {

    private static final Logger log = LoggerFactory.getLogger(EffectService.class);

    private EffectService() {
    }

    private static final class Holder {
        private static final EffectService INSTANCE = new EffectService();
    }

    public static EffectService gI() {
        return Holder.INSTANCE;
    }

    public void sendPetFollow(Player player, short smallId) {
        if (player == null) return;
        Message msg = null;
        try {
            msg = new Message(31);
            msg.writer().writeInt((int) player.id);
            if (smallId == 0) {
                msg.writer().writeByte(0);
            } else {
                msg.writer().writeByte(1);
                msg.writer().writeShort(smallId);
                msg.writer().writeByte(1);
                int[] fr = new int[]{0, 1, 2, 3, 4, 5, 6, 7};
                msg.writer().writeByte(fr.length);
                for (int value : fr) {
                    msg.writer().writeByte(value);
                }
                msg.writer().writeShort(smallId == 15067 ? 65 : 75);
                msg.writer().writeShort(smallId == 15067 ? 65 : 75);
            }
            Service.gI().sendMessAllPlayerInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi gui goi tin EffectService cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendBadgesPlayer(Player player, int sec, int idImg) {
        if (player == null) return;
        Message msg = null;
        try {
            msg = new Message(24);
            msg.writer().writeByte(2);
            msg.writer().writeInt((int) player.id);
            msg.writer().writeByte(sec);
            msg.writer().writeShort(idImg);
            Service.gI().sendMessAllPlayerInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi gui goi tin EffectService cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendChibi(Player player) {
        if (player == null || player.effectSkill == null) return;
        short smallId = (short) (player.effectSkill.isChibi ? player.typeChibi + 5000 : 0);
        if (!player.effectSkill.isChibi) {
            sendPetFollow(player, smallId);
            return;
        }
        Message msg = null;
        try {
            msg = new Message(31);
            msg.writer().writeInt((int) player.id);
            if (smallId == 0) {
                msg.writer().writeByte(0);
            } else {
                msg.writer().writeByte(1);
                msg.writer().writeShort(smallId);
                msg.writer().writeByte(1);
                int[] fr = new int[]{0, 1, 2};
                msg.writer().writeByte(fr.length);
                for (int value : fr) {
                    msg.writer().writeByte(value);
                }
                msg.writer().writeShort(32);
                msg.writer().writeShort(32);
            }
            Service.gI().sendMessAllPlayerInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi gui goi tin EffectService cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendChibiFollowToMe(Player me, Player pl) {
        if (me == null || pl == null || pl.effectSkill == null) return;
        short smallId = (short) (pl.effectSkill.isChibi ? pl.typeChibi + 5000 : 0);
        Message msg = null;
        try {
            msg = new Message(31);
            msg.writer().writeInt((int) pl.id);
            msg.writer().writeByte(1);
            msg.writer().writeShort(smallId);
            msg.writer().writeByte(1);
            int[] fr = new int[]{0, 1, 2};
            msg.writer().writeByte(fr.length);
            for (int value : fr) {
                msg.writer().writeByte(value);
            }
            msg.writer().writeShort(32);
            msg.writer().writeShort(32);
            me.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui hieu ung chibi cho player {}", me.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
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
        if (pl == null || plReceive == null) return;
        Message msg = null;
        try {
            msg = new Message(-128);
            msg.writer().writeByte(0);
            msg.writer().writeInt((int) pl.id);
            msg.writer().writeShort(idEff);
            msg.writer().writeByte(layer);
            msg.writer().writeByte(loop);
            msg.writer().writeShort(loopCount);
            msg.writer().writeByte(0);
            plReceive.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui hieu ung nhan vat cho player {}", plReceive.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendEffAllPlayer(Player pl, int idEff, int layer, int loop, int loopCount) {
        if (pl == null || pl.zone == null) return;
        Message msg = null;
        try {
            msg = new Message(-128);
            msg.writer().writeByte(0);
            msg.writer().writeInt((int) pl.id);
            msg.writer().writeShort(idEff);
            msg.writer().writeByte(layer);
            msg.writer().writeByte(loop);
            msg.writer().writeShort(loopCount);
            msg.writer().writeByte(0);
            Service.gI().sendMessAllPlayerInMap(pl.zone, msg);
        } catch (Exception e) {
            log.warn("Loi gui hieu ung trong zone cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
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
            Message msg = null;
            try {
                msg = new Message(-128);
                msg.writer().writeByte(0);
                msg.writer().writeInt((int) pl.id);
                msg.writer().writeShort(effIds[i]);
                msg.writer().writeByte(i);
                msg.writer().writeByte(0);
                msg.writer().writeShort(0);
                msg.writer().writeByte(0);
                Service.gI().sendMessAllPlayerInMap(pl.zone, msg);
            } catch (Exception e) {
                e.printStackTrace();
            } finally {
                if (msg != null) {
                    msg.cleanup();
                }
            }
        }
    }

    public void removeEffAllPlayer(Player pl) {
        if (pl == null || pl.zone == null) return;
        Message msg = null;
        try {
            msg = new Message(-128);
            msg.writer().writeByte(2);
            msg.writer().writeInt((int) pl.id);
            Service.gI().sendMessAllPlayerInMap(pl.zone, msg);
        } catch (Exception e) {
            log.warn("Loi gui hieu ung trong zone cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void removeEffPlayer(Player pl, int idEff) {
        if (pl == null || pl.zone == null) return;
        Message msg = null;
        try {
            msg = new Message(-128);
            msg.writer().writeByte(1);
            msg.writer().writeInt((int) pl.id);
            msg.writer().writeShort(idEff);
            Service.gI().sendMessAllPlayerInMap(pl.zone, msg);
        } catch (Exception e) {
            log.warn("Loi gui hieu ung trong zone cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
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
