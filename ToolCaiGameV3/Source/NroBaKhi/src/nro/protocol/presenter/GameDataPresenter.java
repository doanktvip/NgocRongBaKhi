package nro.protocol.presenter;

import java.io.ByteArrayOutputStream;
import java.io.File;
import java.io.IOException;
import java.nio.ByteBuffer;
import java.nio.channels.FileChannel;
import java.nio.file.StandardOpenOption;
import nro.data.DataGame;
import nro.interfaces.ISession;
import nro.models.player.system.Template.BgItem;
import nro.models.player.system.Template.HeadAvatar;
import nro.models.player.system.Template.MapTemplate;
import nro.models.player.system.Template.MobTemplate;
import nro.models.player.system.Template.NpcTemplate;
import nro.models.player.system.Template.SkillTemplate;
import nro.models.skill.NClass;
import nro.models.skill.Skill;
import nro.network.Message;
import nro.network.MySession;
import nro.server.Manager;
import nro.services.Service;
import nro.utils.FileIO;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Presenter chịu trách nhiệm đóng gói toàn bộ gói tin đồng bộ dữ liệu game, map, skill, icon, effect, res.
 */
public final class GameDataPresenter {

    private static final Logger log = LoggerFactory.getLogger(GameDataPresenter.class);

    private GameDataPresenter() {
    }

    private static final class Holder {
        private static final GameDataPresenter INSTANCE = new GameDataPresenter();
    }

    public static GameDataPresenter gI() {
        return Holder.INSTANCE;
    }

    public void sendVersionGame(MySession session) {
        Message msg = null;
        try {
            msg = Service.gI().messageNotMap((byte) 4);
            msg.writer().writeByte(DataGame.vsData);
            msg.writer().writeByte(DataGame.vsMap);
            msg.writer().writeByte(DataGame.vsSkill);
            msg.writer().writeByte(DataGame.vsItem);
            msg.writer().writeByte(0);

            msg.writer().writeByte(Manager.CAPTIONS.size());
            for (int i = 0; i < Manager.CAPTIONS.size(); i++) {
                msg.writer().writeLong(Manager.CAPTIONS.get(i).power);
            }
            session.sendMessage(msg);
        } catch (IOException e) {
            log.warn("Loi gui version game", e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void updateData(MySession session) {
        final byte[] dart = FileIO.readFile("data/update_data/dart");
        final byte[] arrow = FileIO.readFile("data/update_data/arrow");
        final byte[] effect = FileIO.readFile("data/update_data/effect");
        final byte[] image = FileIO.readFile("data/update_data/image");
        final byte[] part = FileIO.readFile("data/update_data/part");
        final byte[] skill = FileIO.readFile("data/update_data/skill");

        Message msg = null;
        try {
            msg = new Message(-87);
            msg.writer().writeByte(DataGame.vsData);
            msg.writer().writeInt(dart.length);
            msg.writer().write(dart);
            msg.writer().writeInt(arrow.length);
            msg.writer().write(arrow);
            msg.writer().writeInt(effect.length);
            msg.writer().write(effect);
            msg.writer().writeInt(image.length);
            msg.writer().write(image);
            msg.writer().writeInt(part.length);
            msg.writer().write(part);
            msg.writer().writeInt(skill.length);
            msg.writer().write(skill);

            session.doSendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui updateData (-87)", e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void updateMap(MySession session) {
        Message msg = null;
        try {
            msg = Service.gI().messageNotMap((byte) 6);
            msg.writer().writeByte(DataGame.vsMap);
            msg.writer().writeByte(Manager.MAP_TEMPLATES.length);
            for (MapTemplate temp : Manager.MAP_TEMPLATES) {
                msg.writer().writeUTF(temp.name);
            }
            msg.writer().writeByte(Manager.NPC_TEMPLATES.size());
            for (NpcTemplate temp : Manager.NPC_TEMPLATES) {
                msg.writer().writeUTF(temp.name);
                msg.writer().writeShort(temp.head);
                msg.writer().writeShort(temp.body);
                msg.writer().writeShort(temp.leg);
                msg.writer().writeByte(0);
            }
            msg.writer().writeByte(Manager.MOB_TEMPLATES.size());
            for (MobTemplate temp : Manager.MOB_TEMPLATES) {
                msg.writer().writeByte(temp.type);
                msg.writer().writeUTF(temp.name);
                msg.writer().writeInt(temp.hp);
                msg.writer().writeByte(temp.rangeMove);
                msg.writer().writeByte(temp.speed);
                msg.writer().writeByte(temp.dartType);
            }
            for (NpcTemplate temp : Manager.NPC_TEMPLATES) {
                msg.writer().writeByte(temp.layerMode);
            }
            session.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui updateMap", e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void updateSkill(MySession session) {
        Message msg = null;
        try {
            msg = new Message(-28);
            msg.writer().writeByte(7);
            msg.writer().writeByte(DataGame.vsSkill);
            msg.writer().writeByte(0);

            msg.writer().writeByte(Manager.NCLASS.size());
            for (NClass nClass : Manager.NCLASS) {
                msg.writer().writeUTF(nClass.name);

                msg.writer().writeByte(nClass.skillTemplatess.size());
                for (SkillTemplate skillTemp : nClass.skillTemplatess) {
                    msg.writer().writeByte(skillTemp.id);
                    msg.writer().writeUTF(skillTemp.name);
                    msg.writer().writeByte(skillTemp.maxPoint);
                    msg.writer().writeByte(skillTemp.manaUseType);
                    msg.writer().writeByte(skillTemp.type);
                    msg.writer().writeShort(skillTemp.iconId);
                    msg.writer().writeUTF(skillTemp.damInfo);
                    msg.writer().writeUTF("null");
                    if (skillTemp.id != 0) {
                        msg.writer().writeByte(skillTemp.skillss.size());
                        for (Skill skill : skillTemp.skillss) {
                            msg.writer().writeShort(skill.skillId);
                            msg.writer().writeByte(skill.point);
                            msg.writer().writeLong(skill.powRequire);
                            msg.writer().writeShort(skill.manaUse);
                            msg.writer().writeInt(skill.coolDown);
                            msg.writer().writeShort(skill.dx);
                            msg.writer().writeShort(skill.dy);
                            msg.writer().writeByte(skill.maxFight);
                            msg.writer().writeShort(skill.damage);
                            msg.writer().writeShort(skill.price);
                            msg.writer().writeUTF(skill.moreInfo);
                        }
                    } else {
                        msg.writer().writeByte(skillTemp.skillss.size() + 2);
                        for (Skill skill : skillTemp.skillss) {
                            msg.writer().writeShort(skill.skillId);
                            msg.writer().writeByte(skill.point);
                            msg.writer().writeLong(skill.powRequire);
                            msg.writer().writeShort(skill.manaUse);
                            msg.writer().writeInt(skill.coolDown);
                            msg.writer().writeShort(skill.dx);
                            msg.writer().writeShort(skill.dy);
                            msg.writer().writeByte(skill.maxFight);
                            msg.writer().writeShort(skill.damage);
                            msg.writer().writeShort(skill.price);
                            msg.writer().writeUTF(skill.moreInfo);
                        }
                        for (int i = 105; i <= 106; i++) {
                            msg.writer().writeShort(i);
                            msg.writer().writeByte(0);
                            msg.writer().writeLong(0);
                            msg.writer().writeShort(0);
                            msg.writer().writeInt(0);
                            msg.writer().writeShort(0);
                            msg.writer().writeShort(0);
                            msg.writer().writeByte(0);
                            msg.writer().writeShort(0);
                            msg.writer().writeShort(0);
                            msg.writer().writeUTF("");
                        }
                    }
                }
            }
            session.doSendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui updateSkill", e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendEffectTemplate(MySession session, int id, int... idtemp) {
        int idT = id;
        if (idtemp.length > 0 && idtemp[0] != 0) {
            idT = idtemp[0];
        }
        Message msg = null;
        try {
            final byte[] effData = FileIO.readFile("data/effdata/DataEffect_" + idT);
            final byte[] effImg = FileIO.readFile("data/effect/x" + session.zoomLevel + "/ImgEffect_" + idT + ".png");
            if (effData == null || effImg == null) {
                return;
            }
            msg = new Message(-66);
            msg.writer().writeShort(id);
            msg.writer().writeInt(effData.length);
            msg.writer().write(effData);
            if (session.version > 220) {
                msg.writer().write(idT == 60 ? 2 : 0);
            }
            msg.writer().writeInt(effImg.length);
            msg.writer().write(effImg);
            session.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendEffectTemplate (-66)", e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendBgItemVersion(MySession session) {
        Message msg = null;
        try {
            msg = new Message(-93);
            msg.writer().writeShort(Manager.BG_ITEMS.size());
            for (BgItem bgItem : Manager.BG_ITEMS) {
                msg.writer().writeByte(bgItem.id);
            }
            session.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendBgItemVersion (-93)", e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendItemBGTemplate(MySession session, int id) {
        Message msg = null;
        try {
            final byte[] bgTemp = FileIO.readFile("data/item_bg_temp/x" + session.zoomLevel + "/" + id + ".png");
            if (bgTemp == null) {
                return;
            }
            msg = new Message(-32);
            msg.writer().writeShort(id);
            msg.writer().writeInt(bgTemp.length);
            msg.writer().write(bgTemp);
            session.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendItemBGTemplate (-32)", e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendDataItemBG(MySession session) {
        Message msg = null;
        try {
            msg = new Message(-31);
            msg.writer().writeShort(Manager.BG_ITEMS.size());
            for (BgItem bgItem : Manager.BG_ITEMS) {
                msg.writer().writeShort(bgItem.idImage);
                msg.writer().writeByte(bgItem.layer);
                msg.writer().writeShort(bgItem.dx);
                msg.writer().writeShort(bgItem.dy);
                msg.writer().writeByte(0);
            }
            session.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendDataItemBG (-31)", e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendIcon(MySession session, int id) {
        Message msg = null;
        try {
            String path = "data/icon/x" + session.zoomLevel + "/" + id + ".png";
            if (!new File(path).exists()) {
                int[] fallbackZooms = {2, 4, 3, 1};
                for (int fz : fallbackZooms) {
                    if (fz == session.zoomLevel) {
                        continue;
                    }
                    String fbPath = "data/icon/x" + fz + "/" + id + ".png";
                    if (new File(fbPath).exists()) {
                        path = fbPath;
                        break;
                    }
                }
            }
            if (!new File(path).exists()) {
                return;
            }
            final byte[] icon = FileIO.readFile(path);
            if (icon == null) {
                return;
            }
            msg = new Message(-67);
            msg.writer().writeInt(id);
            msg.writer().writeInt(icon.length);
            msg.writer().write(icon);
            session.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendIcon (-67) id={}", id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendSmallVersion(MySession session) {
        Message msg = null;
        try {
            msg = new Message(-77);
            msg.writer().writeShort(DataGame.maxSmallVersion);
            for (int i = 0; i < DataGame.maxSmallVersion; i++) {
                msg.writer().writeByte(0);
            }
            session.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendSmallVersion (-77)", e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void requestMobTemplate(MySession session, int id) {
        Message msg = null;
        try {
            final byte[] mob = FileIO.readFile("data/mob/x" + session.zoomLevel + "/" + id);
            msg = new Message(11);
            msg.writer().writeByte(id);
            msg.writer().write(mob);
            session.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui requestMobTemplate (11) id={}", id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendTileSetInfo(MySession session) {
        Message msg = null;
        try {
            final byte[] data = FileIO.readFile("data/map/tile_set_info");
            msg = new Message(-82);
            msg.writer().write(data);
            session.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendTileSetInfo (-82)", e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendMapTemp(MySession session, int id) {
        Message msg = null;
        try {
            final byte[] data = FileIO.readFile("data/map/tile_map_data/" + id);
            if (data == null) {
                return;
            }
            msg = new Message(-28);
            msg.writer().writeByte(10);
            msg.writer().write(data);
            session.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendMapTemp (-28 sub 10) id={}", id, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendHeadAvatar(Message msg) {
        try {
            msg.writer().writeShort(Manager.HEAD_AVATARS.size());
            for (HeadAvatar ha : Manager.HEAD_AVATARS) {
                msg.writer().writeShort(ha.headId);
                msg.writer().writeShort(ha.avatarId);
            }
        } catch (Exception e) {
            log.warn("Loi gui sendHeadAvatar", e);
        }
    }

    public void sendImageByName(MySession session, String imgName) {
        Message msg = null;
        try {
            msg = new Message(66);
            msg.writer().writeUTF(imgName);
            msg.writer().writeByte(Manager.getNFrameImageByName(imgName));

            final byte[] data = FileIO.readFile("data/img_by_name/x" + session.zoomLevel + "/" + imgName + ".png");
            if (data == null) {
                msg.writer().writeInt(0);
            } else {
                msg.writer().writeInt(data.length);
                msg.writer().write(data);
            }
            session.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendImageByName (66) {}", imgName, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendVersionRes(ISession session) {
        Message msg = null;
        try {
            msg = new Message(-74);
            msg.writer().writeByte(0);
            msg.writer().writeInt(DataGame.vsRes);
            session.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendVersionRes (-74)", e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendSizeRes(MySession session) {
        Message msg = null;
        try {
            msg = new Message(-74);
            msg.writer().writeByte(1);
            final File[] files = new File("data/res/x" + session.zoomLevel).listFiles();
            if (files != null) {
                msg.writer().writeShort(files.length);
            } else {
                msg.writer().writeShort(0);
            }
            session.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendSizeRes (-74)", e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendRes(MySession session) {
        Message msg = null;
        try {
            File dir = new File("data/res/x" + session.zoomLevel);
            File[] files = dir.listFiles();
            if (files != null) {
                for (final File fileEntry : files) {
                    String original = fileEntry.getName();
                    try (FileChannel fileChannel = FileChannel.open(fileEntry.toPath(), StandardOpenOption.READ)) {
                        ByteBuffer buffer = ByteBuffer.allocate(1024 * 1024);
                        ByteArrayOutputStream byteArrayOutputStream = new ByteArrayOutputStream();
                        int bytesRead;
                        while ((bytesRead = fileChannel.read(buffer)) > 0) {
                            buffer.flip();
                            byteArrayOutputStream.write(buffer.array(), 0, bytesRead);
                            buffer.clear();
                        }
                        byte[] res = byteArrayOutputStream.toByteArray();
                        msg = new Message(-74);
                        msg.writer().writeByte(2);
                        msg.writer().writeUTF(original);
                        msg.writer().writeInt(res.length);
                        msg.writer().write(res);
                        session.sendMessage(msg);
                        msg.cleanup();
                        msg = null;
                    } catch (IOException e) {
                        log.warn("Loi doc file res {}", original, e);
                    }
                }
            }
            msg = new Message(-74);
            msg.writer().writeByte(3);
            msg.writer().writeInt(DataGame.vsRes);
            session.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendRes (-74)", e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void sendLinkIP(MySession session) {
        Message msg = null;
        try {
            msg = new Message(-29);
            msg.writer().writeByte(2);
            msg.writer().writeUTF(DataGame.LINK_IP_PORT + ",0,0");
            msg.writer().writeByte(1);
            session.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Loi gui sendLinkIP (-29)", e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
}
