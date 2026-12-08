package nro.protocol.presenter;

import java.util.List;
import nro.models.item.Item;
import nro.models.item.Item.ItemOption;
import nro.models.mob.Mob;
import java.util.List;
import nro.models.player.system.Template.FlagBag;
import nro.models.player.Player;
import nro.network.Message;
import nro.network.MySession;
import nro.services.Service;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Presenter chịu trách nhiệm đóng gói và truyền tải các gói tin về ngoại trang,
 * cải trang, hiển thị thú cưng, danh hiệu và nhận diện nhân vật/quái vật (-90, -64, -112, -41, -97, -107, -119).
 * Tách biệt hoàn toàn khỏi Service.java.
 */
public final class PlayerAppearancePresenter {

    private static final Logger log = LoggerFactory.getLogger(PlayerAppearancePresenter.class);
    private static final PlayerAppearancePresenter INSTANCE = new PlayerAppearancePresenter();

    private PlayerAppearancePresenter() {
    }

    public static PlayerAppearancePresenter gI() {
        return INSTANCE;
    }

    public void sendCaitrang(Player player) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-90);
            msg.writer().writeByte(1); // check type
            msg.writer().writeInt((int) player.id); // id player
            short head = player.getHead();
            short body = player.getBody();
            short leg = player.getLeg();

            msg.writer().writeShort(head); // set head
            msg.writer().writeShort(body); // set body
            msg.writer().writeShort(leg);  // set leg
            msg.writer().writeByte(player.effectSkill != null && player.effectSkill.isMonkey ? 1 : 0); // set khi
            Service.gI().sendMessAllPlayerInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi gui goi tin cai trang (-90) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void setNotMonkey(Player player) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-90);
            msg.writer().writeByte(-1);
            msg.writer().writeInt((int) player.id);
            Service.gI().sendMessAllPlayerInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi huy trang thai khi (-90) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendFlagBag(Player pl) {
        if (pl == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-64);
            msg.writer().writeInt((int) pl.id);
            msg.writer().writeByte(pl.getFlagBag());
            Service.gI().sendMessAllPlayerInMap(pl, msg);
        } catch (Exception e) {
            log.warn("Loi gui co deo lung (-64) cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendBodyMob(Mob mob, int type, int idIcon) {
        if (mob == null || mob.zone == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-112);
            msg.writer().writeByte(type);
            msg.writer().writeByte(mob.id);
            if (type == 1) {
                msg.writer().writeShort(idIcon); // set body
            }
            Service.gI().sendMessAllPlayerInMap(mob.zone, msg);
        } catch (Exception e) {
            log.warn("Loi gui ngoai hinh mob (-112) mobId={}", mob.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendCaption(MySession session, byte gender) {
        if (session == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-41);
            List<String> captions = Service.gI().ListCaption(gender);
            msg.writer().writeByte(captions.size());
            for (String caption : captions) {
                msg.writer().writeUTF(caption);
            }
            session.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui caption cap do (-41) cho session {}", session.getIP(), e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendHavePet(Player player) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-107);
            msg.writer().writeByte(player.pet == null ? 0 : 1);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui trang thai co de tu (-107) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void showInfoPet(Player pl) {
        if (pl == null || pl.pet == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-107);
            msg.writer().writeByte(2);
            msg.writer().writeShort(pl.pet.getAvatar());
            msg.writer().writeByte(pl.pet.inventory.itemsBody.size());

            for (Item item : pl.pet.inventory.itemsBody) {
                if (!item.isNotNullItem()) {
                    msg.writer().writeShort(-1);
                } else {
                    msg.writer().writeShort(item.template.id);
                    msg.writer().writeInt(item.quantity);
                    msg.writer().writeUTF(item.getInfo());
                    msg.writer().writeUTF(item.getContent());

                    int countOption = item.itemOptions.size();
                    msg.writer().writeByte(countOption);
                    for (ItemOption iop : item.itemOptions) {
                        msg.writer().writeByte(iop.optionTemplate.id);
                        msg.writer().writeShort(iop.param);
                    }
                }
            }

            msg.writer().writeLong(pl.pet.nPoint.hp);
            msg.writer().writeLong(pl.pet.nPoint.hpMax);
            msg.writer().writeLong(pl.pet.nPoint.mp);
            msg.writer().writeLong(pl.pet.nPoint.mpMax);
            msg.writer().writeLong(pl.pet.nPoint.dame);
            msg.writer().writeUTF(pl.pet.name);
            msg.writer().writeUTF(Service.gI().getCurrStrLevel(pl.pet));
            msg.writer().writeLong(pl.pet.nPoint.power);
            msg.writer().writeLong(pl.pet.nPoint.tiemNang);
            msg.writer().writeByte(pl.pet.getStatus());
            msg.writer().writeShort(pl.pet.nPoint.stamina);
            msg.writer().writeShort(pl.pet.nPoint.maxStamina);
            msg.writer().writeByte(pl.pet.nPoint.crit);
            msg.writer().writeShort((int) pl.pet.nPoint.def);
            int sizeSkill = pl.pet.playerSkill.skills.size();
            msg.writer().writeByte(5); // count pet skill
            for (int i = 0; i < sizeSkill; i++) {
                if (pl.pet.playerSkill.skills.get(i).skillId != -1) {
                    msg.writer().writeShort(pl.pet.playerSkill.skills.get(i).skillId);
                } else {
                    switch (i) {
                        case 1:
                            msg.writer().writeShort(-1);
                            msg.writer().writeUTF("Cần đạt sức mạnh 150tr để mở");
                            break;
                        case 2:
                            msg.writer().writeShort(-1);
                            msg.writer().writeUTF("Cần đạt sức mạnh 1tỷ5 để mở");
                            break;
                        case 3:
                            msg.writer().writeShort(-1);
                            msg.writer().writeUTF("Cần đạt sức mạnh 20tỷ để mở");
                            break;
                        case 4:
                            msg.writer().writeShort(-1);
                            if (pl.pet.typePet == 2 || pl.pet.typePet == 3 || pl.pet.typePet == 4) {
                                msg.writer().writeUTF("Cần đạt sức mạnh 40tỷ để mở");
                            } else {
                                msg.writer().writeUTF("Không thể mở kỹ năng này");
                            }
                            break;
                        default:
                            msg.writer().writeShort(-1);
                            msg.writer().writeUTF("Cần đạt sức mạnh 60tỷ để mở");
                            break;
                    }
                }
            }
            pl.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui chi tiet thong so pet (-107) cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendNangDong(Player player) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-97);
            msg.writer().writeInt(0);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui diem nang dong (-97) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendTopRank(Player pl) {
        if (pl == null || pl.superRank == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-119);
            msg.writer().writeInt(pl.superRank.rank);
            pl.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui vi tri top rank (-119) cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendFusionEffect(Player master, int type) {
        if (master == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(125);
            msg.writer().writeByte(type);
            msg.writer().writeInt((int) master.id);
            Service.gI().sendMessAllPlayerInMap(master, msg);
        } catch (Exception e) {
            log.warn("Loi sendFusionEffect 125 master={}", master.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void playerInfoUpdate(Player pl, Player plR, String plName, int plHead, int plBody, int plLeg) {
        if (pl == null) {
            return;
        }
        Message msg = null;
        try {
            msg = Service.gI().messageSubCommand((byte) 7);
            msg.writer().writeInt((int) pl.id);
            if (pl.clan != null) {
                msg.writer().writeInt(pl.clan.id);
            } else if (pl.isCopy) {
                msg.writer().writeInt(-2);
            } else {
                msg.writer().writeInt(-1);
            }
            msg.writer().writeByte(Service.gI().getCurrLevel(pl));
            msg.writer().writeBoolean(false);
            msg.writer().writeByte(pl.typePk);
            msg.writer().writeByte(pl.gender);
            msg.writer().writeByte(pl.gender);
            msg.writer().writeShort(plHead);
            msg.writer().writeUTF(plName);
            msg.writer().writeInt((int) pl.nPoint.hp);
            msg.writer().writeInt((int) pl.nPoint.hpMax);
            msg.writer().writeShort(plBody);
            msg.writer().writeShort(plLeg);
            int flagbag = pl.getFlagBag();
            if (pl.isPl() && plR.getSession().version >= 220) {
                switch (flagbag) {
                    case 83 ->
                        flagbag = 205;
                }
            }
            msg.writer().writeByte(flagbag); //bag
            msg.writer().writeByte(-1);
            msg.writer().writeShort(pl.location.x);
            msg.writer().writeShort(pl.location.y);
            msg.writer().writeShort(0);
            msg.writer().writeShort(0);
            msg.writer().writeByte(0);
            msg.writer().writeShort(pl.getAura()); //idauraeff
            msg.writer().writeByte(pl.getEffFront()); //seteff
            msg.writer().writeShort(pl.getHat()); //id hat
            plR.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi playerInfoUpdate pl={} plR={}", pl.id, plR != null ? plR.id : -1, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendPlayerInfo(Player player) {
        if (player == null || player.session == null) {
            return;
        }
        Message msg = null;
        try {
            msg = Service.gI().messageSubCommand((byte) 7);
            msg.writer().writeInt((int) player.id);
            msg.writer().writeInt(player.clan != null ? player.clan.id : -1);
            msg.writer().writeByte(player.typePk);
            msg.writer().writeByte(player.gender);
            msg.writer().writeShort(player.getHead());
            msg.writer().writeUTF(player.name);
            msg.writer().writeInt((int) player.nPoint.hp);
            msg.writer().writeInt((int) player.nPoint.hpMax);
            msg.writer().writeShort(player.getBody());
            msg.writer().writeShort(player.getLeg());
            msg.writer().writeByte(player.getFlagBag());
            msg.writer().writeByte(-1);
            msg.writer().writeShort(player.location.x);
            msg.writer().writeShort(player.location.y);
            msg.writer().writeShort(0);
            msg.writer().writeShort(0);
            msg.writer().writeByte(0);
            Service.gI().sendMessAllPlayer(msg);
        } catch (Exception e) {
            log.warn("Loi sendPlayerInfo player={}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendIconFlagChoose(Player player, FlagBag fb) {
        if (player == null || fb == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-62);
            msg.writer().writeByte(fb.id);
            msg.writer().writeByte(fb.iconEffect.length + 1);
            msg.writer().writeShort(fb.iconId);
            for (Short iconId : fb.iconEffect) {
                msg.writer().writeShort(iconId);
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendIconFlagChoose cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendIconEffectFlag(Player player, FlagBag fb) {
        if (player == null || fb == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-63);
            msg.writer().writeByte(fb.id);
            msg.writer().writeByte(fb.iconEffect.length);
            for (Short iconId : fb.iconEffect) {
                msg.writer().writeShort(iconId);
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendIconEffectFlag cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendListFlagClan(Player pl, List<FlagBag> list) {
        if (pl == null || list == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-46);
            msg.writer().writeByte(1);
            msg.writer().writeByte(list.size());
            for (FlagBag fb : list) {
                msg.writer().writeByte(fb.id);
                msg.writer().writeUTF(fb.name);
                msg.writer().writeInt(fb.gold);
                msg.writer().writeInt(fb.gem);
            }
            pl.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendListFlagClan cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
