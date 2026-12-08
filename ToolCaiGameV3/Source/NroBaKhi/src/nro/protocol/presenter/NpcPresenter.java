package nro.protocol.presenter;

import java.util.List;
import nro.models.map.Map;
import nro.models.map.Zone;
import nro.models.npc.NpcFactory;
import nro.models.player.Player;
import nro.interfaces.ISession;
import nro.network.Message;
import nro.services.InventoryService;
import nro.services.Service;
import nro.services.SubMenuService.SubMenu;
import nro.services.func.Input.SubInput;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Presenter chịu trách nhiệm đóng gói toàn bộ các gói tin liên quan đến NPC, Menu, Magic Tree, Trứng và Hội thoại:
 * cmd 32: Mở Menu NPC
 * cmd 124: NPC Chat (nói chuyện trong map hoặc cá nhân)
 * cmd -34: Đậu thần (load đậu, mở menu cây đậu, thu hoạch đậu)
 * cmd -122: Trứng Mabu / Dưa hấu
 * cmd -117: Hủy trứng
 * cmd -81: Hiệu ứng học skill tuyệt kỹ tại Whis
 */
public final class NpcPresenter {

    private static final Logger log = LoggerFactory.getLogger(NpcPresenter.class);
    private static final NpcPresenter INSTANCE = new NpcPresenter();

    private NpcPresenter() {
    }

    public static NpcPresenter gI() {
        return INSTANCE;
    }

    public void openMenu(Player player, int npcId, int indexMenu, String npcSay, String... menuSelect) {
        if (player == null) {
            return;
        }
        player.idMark.setIndexMenu(indexMenu);
        Message msg = null;
        try {
            msg = new Message(32);
            msg.writer().writeShort(npcId);
            msg.writer().writeUTF(npcSay);
            msg.writer().writeByte(menuSelect.length);
            for (String menu : menuSelect) {
                msg.writer().writeUTF(menu);
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi mo menu npcId={} cho player {}", npcId, player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void openMenuWithObject(Player player, int npcId, int indexMenu, String npcSay, String[] menuSelect, Object object) {
        if (player == null) {
            return;
        }
        NpcFactory.PLAYERID_OBJECT.put(player.id, object);
        openMenu(player, npcId, indexMenu, npcSay, menuSelect);
    }

    public void sendNpcChat(Player player, short npcId, String text) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(124);
            msg.writer().writeShort(npcId);
            msg.writer().writeUTF(text);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui npc chat npcId={} cho player {}", npcId, player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendNpcChat(Zone zone, short npcId, String text) {
        if (zone == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(124);
            msg.writer().writeShort(npcId);
            msg.writer().writeUTF(text);
            Service.gI().sendMessAllPlayerInMap(zone, msg);
        } catch (Exception e) {
            log.warn("Loi gui npc chat zone npcId={}", npcId, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendNpcChatAllMap(Map map, short npcId, String text) {
        if (map == null || map.zones == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(124);
            msg.writer().writeShort(npcId);
            msg.writer().writeUTF(text);
            for (Zone zone : map.zones) {
                Service.gI().sendMessAllPlayerInMap(zone, msg);
            }
        } catch (Exception e) {
            log.warn("Loi gui npc chat all map npcId={}", npcId, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendMagicTree(Player player, short treeIcon, String name, short posX, short posY, byte level, short currPeas, short maxPeas, String text, int seconds, int[][] posPeas, boolean isUpgrade) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-34);
            msg.writer().writeByte(0);
            msg.writer().writeShort(treeIcon);
            msg.writer().writeUTF(name);
            msg.writer().writeShort(posX);
            msg.writer().writeShort(posY);
            msg.writer().writeByte(level);
            msg.writer().writeShort(currPeas);
            msg.writer().writeShort(maxPeas);
            msg.writer().writeUTF(text);
            msg.writer().writeInt(seconds);
            msg.writer().writeByte(posPeas.length);
            for (int[] pos : posPeas) {
                msg.writer().writeByte(pos[0]);
                msg.writer().writeByte(pos[1]);
            }
            msg.writer().writeBoolean(isUpgrade);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui load magic tree cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void openMenuTree(Player player, List<String> menuOptions) {
        if (player == null || menuOptions == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-34);
            msg.writer().writeByte(1);
            for (String option : menuOptions) {
                msg.writer().writeUTF(option);
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi mo menu cay dau cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendHarvestPea(Player player, short currPeas, int seconds) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-34);
            msg.writer().writeByte(2);
            msg.writer().writeShort(currPeas);
            msg.writer().writeInt(seconds);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui thu hoach dau cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendEggInfo(Player player, short eggId, short iconId, int secondsLeft, boolean sendAllMap) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-122);
            msg.writer().writeShort(eggId);
            msg.writer().writeByte(1);
            msg.writer().writeShort(iconId);
            msg.writer().writeByte(0);
            msg.writer().writeInt(secondsLeft);
            if (sendAllMap) {
                Service.gI().sendMessAllPlayerInMap(player, msg);
            } else {
                player.sendMessage(msg);
            }
        } catch (Exception e) {
            log.warn("Loi gui thong tin trung cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void destroyEgg(Player player) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-117);
            msg.writer().writeByte(101);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui destroy egg cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendLearnSkill9(Player player, short npcId, int iconSkill, int usedBk) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-81);
            msg.writer().writeByte(0);
            msg.writer().writeUTF("Skill 9");
            msg.writer().writeUTF("null");
            msg.writer().writeShort(npcId);
            player.sendMessage(msg);
            msg.cleanup();

            msg = new Message(-81);
            msg.writer().writeByte(1);
            msg.writer().writeByte(1);
            msg.writer().writeByte(InventoryService.gI().getIndexItemBag(player, InventoryService.gI().findItemBag(player, 1229)));
            player.sendMessage(msg);
            msg.cleanup();

            msg = new Message(-81);
            msg.writer().writeByte(usedBk == 99 ? 8 : 7);
            msg.writer().writeShort(iconSkill);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui hieu ung hoc skill 9 cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void openMenu(Player player, int npcTempId, int indexMenu, int avatar, String npcSay, String... menuSelect) {
        if (player == null) {
            return;
        }
        player.idMark.setIndexMenu(indexMenu);
        Message msg = null;
        try {
            msg = new Message(32);
            msg.writer().writeShort(npcTempId);
            msg.writer().writeUTF(npcSay);
            msg.writer().writeByte(menuSelect.length);
            for (String menu : menuSelect) {
                msg.writer().writeUTF(menu);
            }
            if (avatar != -1) {
                msg.writer().writeShort(avatar);
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui openMenu(avatar) cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendTutorial(Player player, int tempId, int avatar, String npcSay) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(38);
            msg.writer().writeShort(tempId);
            msg.writer().writeUTF(npcSay);
            if (avatar != -1) {
                msg.writer().writeShort(avatar);
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendTutorial cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendBigMessage(Player player, int avatar, String npcSay, byte type, String select, String confirn) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-70);
            msg.writer().writeShort(avatar);
            msg.writer().writeUTF(npcSay);
            msg.writer().writeByte(type);
            if (type == 1) {
                msg.writer().writeUTF(confirn);
                msg.writer().writeUTF(select);
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendBigMessage cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendInputForm(Player pl, int typeInput, String title, SubInput... subInputs) {
        if (pl == null) {
            return;
        }
        pl.idMark.setTypeInput(typeInput);
        Message msg = null;
        try {
            msg = new Message(-125);
            msg.writer().writeUTF(title);
            msg.writer().writeByte(subInputs.length);
            for (SubInput si : subInputs) {
                msg.writer().writeUTF(si.name);
                msg.writer().writeByte(si.typeInput);
            }
            pl.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendInputForm cho player {}", pl.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendInputForm(ISession session, int typeInput, String title, SubInput... subInputs) {
        if (session == null) {
            return;
        }
        Message msg = null;
        try {
            msg = new Message(-125);
            msg.writer().writeUTF(title);
            msg.writer().writeByte(subInputs.length);
            for (SubInput si : subInputs) {
                msg.writer().writeUTF(si.name);
                msg.writer().writeByte(si.typeInput);
            }
            session.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendInputForm cho session", e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendSubMenu(Player player, SubMenu... subMenus) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = Service.gI().messageSubCommand((byte) 63);
            msg.writer().writeByte(subMenus.length);
            for (SubMenu subMenu : subMenus) {
                msg.writer().writeUTF(subMenu.caption1);
                msg.writer().writeUTF(subMenu.caption2);
                msg.writer().writeShort((short) subMenu.id);
            }
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendSubMenu cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendLearnSkillSuccess(Player player, short skillId) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = Service.gI().messageSubCommand((byte) 62);
            msg.writer().writeShort(skillId);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendLearnSkillSuccess cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendLearnSkillNew(Player player, short skillId) {
        if (player == null) {
            return;
        }
        Message msg = null;
        try {
            msg = Service.gI().messageSubCommand((byte) 23);
            msg.writer().writeShort(skillId);
            player.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendLearnSkillNew cho player {}", player.id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
