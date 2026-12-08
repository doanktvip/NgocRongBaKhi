package nro.protocol.presenter;

import java.util.ArrayList;
import java.util.List;
import nro.consts.ConstPlayer;
import nro.data.DataGame;
import nro.models.item.Item;
import nro.models.item.Item.ItemOption;
import nro.models.player.Player;
import nro.models.skill.Skill;
import nro.network.Message;
import nro.services.Service;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Presenter responsible for serializing player stats, currency, and speed packets:
 * cmd -42: Full character point update (HP, KI, Dame, Def, Crit, Speed)
 * cmd 6: Wallet update (Gold, Gem, Ruby)
 * cmd -8: Movement speed update
 *
 * @author By Antigravity
 */
public final class PlayerStatsPresenter {

    private static final Logger log = LoggerFactory.getLogger(PlayerStatsPresenter.class);
    private static final PlayerStatsPresenter INSTANCE = new PlayerStatsPresenter();

    private PlayerStatsPresenter() {
    }

    public static PlayerStatsPresenter gI() {
        return INSTANCE;
    }

    /**
     * Sends the full character point update packet (-42) to the player.
     */
    public void point(Player player) {
        if (player == null || player.nPoint == null) {
            return;
        }
        player.nPoint.calPoint();
        Service.gI().Send_Info_NV(player);
        if (!player.isPet && !player.isBot && !player.isBoss && !player.isNewPet) {
            Message msg;
            try {
                msg = new Message(-42);
                msg.writer().writeLong(player.nPoint.hpg);
                msg.writer().writeLong(player.nPoint.mpg);
                msg.writer().writeLong(player.nPoint.dameg);
                msg.writer().writeLong(player.nPoint.hpMax);
                msg.writer().writeLong(player.nPoint.mpMax);
                msg.writer().writeLong(player.nPoint.hp);
                msg.writer().writeLong(player.nPoint.mp);
                msg.writer().writeByte(player.nPoint.speed);
                msg.writer().writeByte(20);
                msg.writer().writeByte(20);
                msg.writer().writeByte(1);
                msg.writer().writeLong(player.nPoint.dame);
                msg.writer().writeInt((int) player.nPoint.def);
                msg.writer().writeByte(player.nPoint.crit);
                msg.writer().writeLong(player.nPoint.tiemNang);
                msg.writer().writeShort(100);
                msg.writer().writeShort((int) player.nPoint.defg);
                msg.writer().writeByte(player.nPoint.critg);
                player.sendMessage(msg);
                msg.cleanup();
            } catch (Exception e) {
                log.warn("Loi gui chi so nhan vat (-42) cho player {}", player.id, e);
            }
        }
    }

    /**
     * Sends player currency balance (cmd 6) with version-aware protocol handling.
     */
    public void sendMoney(Player pl) {
        if (pl == null || pl.inventory == null || pl.getSession() == null) {
            return;
        }
        Message msg;
        try {
            msg = new Message(6);
            if (pl.getSession().version >= 214) {
                msg.writer().writeLong(pl.inventory.gold);
            } else {
                msg.writer().writeInt((int) pl.inventory.gold);
            }
            msg.writer().writeInt(pl.inventory.gem);
            msg.writer().writeInt(pl.inventory.ruby);
            pl.sendMessage(msg);
            msg.cleanup();
        } catch (Exception e) {
            log.warn("Loi gui tien te (6) cho player {}", pl.id, e);
        }
    }

    /**
     * Sends movement speed adjustment packet (cmd -8).
     */
    public void sendSpeedPlayer(Player pl, int speed) {
        if (pl == null || pl.nPoint == null) {
            return;
        }
        Message msg;
        try {
            msg = Service.gI().messageSubCommand((byte) 8);
            msg.writer().writeInt((int) pl.id);
            msg.writer().writeByte(speed != -1 ? speed : pl.nPoint.speed);
            pl.sendMessage(msg);
            msg.cleanup();
        } catch (Exception e) {
            log.warn("Loi gui toc do di chuyen (-8) cho player {}", pl.id, e);
        }
    }

    public void sendSkillShortCut(Player player, byte[] skillShortCut) {
        if (player == null || skillShortCut == null) {
            return;
        }
        Message msg = null;
        try {
            msg = Service.gI().messageSubCommand((byte) 61);
            msg.writer().writeUTF("KSkill");
            msg.writer().writeInt(skillShortCut.length);
            msg.writer().write(skillShortCut);
            player.sendMessage(msg);
            msg.cleanup();

            msg = Service.gI().messageSubCommand((byte) 61);
            msg.writer().writeUTF("OSkill");
            msg.writer().writeInt(skillShortCut.length);
            msg.writer().write(skillShortCut);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui skill shortcut cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void player(Player pl) {
        if (pl == null) {
            return;
        }
        Message msg = null;
        try {
            msg = Service.gI().messageSubCommand((byte) 0);
            msg.writer().writeInt((int) pl.id);
            msg.writer().writeByte(pl.playerTask.taskMain.id);
            msg.writer().writeByte(pl.gender);
            msg.writer().writeShort(pl.head);
            msg.writer().writeUTF(pl.name);
            msg.writer().writeByte(0); //cPK
            msg.writer().writeByte(pl.typePk);
            msg.writer().writeLong(pl.nPoint.power);
            msg.writer().writeShort(0);
            msg.writer().writeShort(0);
            msg.writer().writeByte(pl.gender);
            ArrayList<Skill> skills = (ArrayList<Skill>) pl.playerSkill.skills;
            msg.writer().writeByte(pl.playerSkill.getSizeSkill());
            for (Skill skill : skills) {
                if (skill.skillId != -1) {
                    msg.writer().writeShort(skill.skillId);
                }
            }
            if (pl.getSession().version >= 214) {
                msg.writer().writeLong(pl.inventory.gold);
            } else {
                msg.writer().writeInt((int) pl.inventory.gold);
            }
            msg.writer().writeInt(pl.inventory.ruby);
            msg.writer().writeInt(pl.inventory.gem);
            ArrayList<Item> itemsBody = (ArrayList<Item>) pl.inventory.itemsBody;
            msg.writer().writeByte(itemsBody.size());
            for (Item item : itemsBody) {
                if (!item.isNotNullItem()) {
                    msg.writer().writeShort(-1);
                } else {
                    msg.writer().writeShort(item.template.id);
                    msg.writer().writeInt(item.quantity);
                    msg.writer().writeUTF(item.getInfo());
                    msg.writer().writeUTF(item.getContent());
                    List<ItemOption> itemOptions = item.itemOptions;
                    msg.writer().writeByte(itemOptions.size());
                    for (ItemOption itemOption : itemOptions) {
                        msg.writer().writeByte(itemOption.optionTemplate.id);
                        msg.writer().writeShort(itemOption.param);
                    }
                }
            }
            ArrayList<Item> itemsBag = (ArrayList<Item>) pl.inventory.itemsBag;
            msg.writer().writeByte(itemsBag.size());
            for (int i = 0; i < itemsBag.size(); i++) {
                Item item = itemsBag.get(i);
                if (!item.isNotNullItem()) {
                    msg.writer().writeShort(-1);
                } else {
                    msg.writer().writeShort(item.template.id);
                    msg.writer().writeInt(item.quantity);
                    msg.writer().writeUTF(item.getInfo());
                    msg.writer().writeUTF(item.getContent());
                    List<ItemOption> itemOptions = item.itemOptions;
                    msg.writer().writeByte(itemOptions.size());
                    for (ItemOption itemOption : itemOptions) {
                        msg.writer().writeByte(itemOption.optionTemplate.id);
                        msg.writer().writeShort(itemOption.param);
                    }
                }
            }
            ArrayList<Item> itemsBox = (ArrayList<Item>) pl.inventory.itemsBox;
            msg.writer().writeByte(itemsBox.size());
            for (int i = 0; i < itemsBox.size(); i++) {
                Item item = itemsBox.get(i);
                if (!item.isNotNullItem()) {
                    msg.writer().writeShort(-1);
                } else {
                    msg.writer().writeShort(item.template.id);
                    msg.writer().writeInt(item.quantity);
                    msg.writer().writeUTF(item.getInfo());
                    msg.writer().writeUTF(item.getContent());
                    List<ItemOption> itemOptions = item.itemOptions;
                    msg.writer().writeByte(itemOptions.size());
                    for (ItemOption itemOption : itemOptions) {
                        msg.writer().writeByte(itemOption.optionTemplate.id);
                        msg.writer().writeShort(itemOption.param);
                    }
                }
            }
            DataGame.sendHeadAvatar(msg);
            msg.writer().writeShort(514);
            msg.writer().writeShort(515);
            msg.writer().writeShort(537);
            msg.writer().writeByte(pl.fusion.typeFusion != ConstPlayer.NON_FUSION ? 1 : 0);
            msg.writer().writeInt(pl.deltaTime);
            msg.writer().writeByte(pl.isNewMember ? 1 : 0);
            msg.writer().writeShort(pl.getAura());
            msg.writer().writeByte(pl.getEffFront());
            msg.writer().writeShort(pl.getHat());
            pl.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui player subcommand 0 cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendTNSM(Player player, byte type, long param) {
        if (player == null || param <= 0) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-3);
            msg.writer().writeByte(type);
            msg.writer().writeInt((int) param);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendTNSM cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendInfoHp(Player player) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = Service.gI().messageSubCommand((byte) 5);
            msg.writer().writeInt((int) player.nPoint.hp);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendInfoHp cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendInfoMp(Player player) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = Service.gI().messageSubCommand((byte) 6);
            msg.writer().writeInt((int) player.nPoint.mp);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendInfoMp cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendInfoHpMpMoney(Player player) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = Service.gI().messageSubCommand((byte) 4);
            try {
                if (player.getSession().version >= 214) {
                    msg.writer().writeLong(player.inventory.gold);
                } else {
                    msg.writer().writeInt((int) player.inventory.gold);
                }
            } catch (Exception e) {
                msg.writer().writeInt((int) player.inventory.gold);
            }
            msg.writer().writeInt(player.inventory.gem);
            msg.writer().writeInt((int) player.nPoint.hp);
            msg.writer().writeInt((int) player.nPoint.mp);
            msg.writer().writeInt(player.inventory.ruby);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendInfoHpMpMoney cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendCurrentStamina(Player player) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-68);
            msg.writer().writeShort(player.nPoint.stamina);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendCurrentStamina cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendMaxStamina(Player player) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-69);
            msg.writer().writeShort(player.nPoint.maxStamina);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendMaxStamina cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendTypePk(Player player) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = Service.gI().messageSubCommand((byte) 35);
            msg.writer().writeInt((int) player.id);
            msg.writer().writeByte(player.typePk);
            Service.gI().sendMessAllPlayerInMap(player, msg);
        } catch (Exception e) {
            log.warn("Loi gui sendTypePk cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
