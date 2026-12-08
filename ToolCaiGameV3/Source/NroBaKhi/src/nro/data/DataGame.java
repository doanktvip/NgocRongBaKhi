package nro.data;

import java.util.HashMap;
import java.util.Map;
import nro.interfaces.ISession;
import nro.network.Message;
import nro.network.MySession;
import nro.protocol.presenter.GameDataPresenter;

public class DataGame {

    public static byte vsData = 9;
    public static byte vsMap = 2;
    public static byte vsSkill = 1;
    public static byte vsItem = 9;
    public static int vsRes = 1;
    public static short maxSmallVersion = 32767;

    public static String LINK_IP_PORT = "NroBaKhi:127.0.0.1:14445:0";
    public static Map<Object, Object> MAP_MOUNT_NUM = new HashMap<>();

    public static void sendVersionGame(MySession session) {
        GameDataPresenter.gI().sendVersionGame(session);
    }

    public static void updateData(MySession session) {
        GameDataPresenter.gI().updateData(session);
    }

    public static void updateMap(MySession session) {
        GameDataPresenter.gI().updateMap(session);
    }

    public static void updateSkill(MySession session) {
        GameDataPresenter.gI().updateSkill(session);
    }

    public static void sendDataImageVersion(MySession session) {
    }

    public static void sendEffectTemplate(MySession session, int id, int... idtemp) {
        GameDataPresenter.gI().sendEffectTemplate(session, id, idtemp);
    }

    public static void sendBgItemVersion(MySession session) {
        GameDataPresenter.gI().sendBgItemVersion(session);
    }

    public static void sendItemBGTemplate(MySession session, int id) {
        GameDataPresenter.gI().sendItemBGTemplate(session, id);
    }

    public static void sendDataItemBG(MySession session) {
        GameDataPresenter.gI().sendDataItemBG(session);
    }

    public static void sendIcon(MySession session, int id) {
        GameDataPresenter.gI().sendIcon(session, id);
    }

    public static void sendSmallVersion(MySession session) {
        GameDataPresenter.gI().sendSmallVersion(session);
    }

    public static void requestMobTemplate(MySession session, int id) {
        GameDataPresenter.gI().requestMobTemplate(session, id);
    }

    public static void sendTileSetInfo(MySession session) {
        GameDataPresenter.gI().sendTileSetInfo(session);
    }

    public static void sendMapTemp(MySession session, int id) {
        GameDataPresenter.gI().sendMapTemp(session, id);
    }

    public static void sendHeadAvatar(Message msg) {
        GameDataPresenter.gI().sendHeadAvatar(msg);
    }

    public static void sendImageByName(MySession session, String imgName) {
        GameDataPresenter.gI().sendImageByName(session, imgName);
    }

    public static void sendVersionRes(ISession session) {
        GameDataPresenter.gI().sendVersionRes(session);
    }

    public static void sendSizeRes(MySession session) {
        GameDataPresenter.gI().sendSizeRes(session);
    }

    public static void sendRes(MySession session) {
        GameDataPresenter.gI().sendRes(session);
    }

    public static void sendLinkIP(MySession session) {
        GameDataPresenter.gI().sendLinkIP(session);
    }
}
