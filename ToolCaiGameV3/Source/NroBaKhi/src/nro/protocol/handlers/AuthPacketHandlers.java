package nro.protocol.handlers;

import nro.data.DataGame;
import nro.interfaces.ISession;
import nro.protocol.router.PacketRouter;
import nro.server.Controller;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Handler điều phối các gói tin xác thực, kết nối và dữ liệu tài nguyên client:
 * - Cmd -27: Bắt tay gửi key & version
 * - Cmd -111: Phiên bản ảnh client
 * - Cmd 11: Yêu cầu template mob
 * - Cmd -101: Thông báo tải game
 * - Cmd -87: Cập nhật dữ liệu
 * - Cmd -67: Yêu cầu icon
 * - Cmd 66: Yêu cầu ảnh theo tên
 * - Cmd -32: Yêu cầu hình nền (ItemBG)
 * - Cmd 42: Đăng ký nhanh (tạm đóng)
 * - Cmd 126, -78, -114, 27: Gói tin hỗ trợ/ping client
 */
public final class AuthPacketHandlers {

    private static final Logger log = LoggerFactory.getLogger(AuthPacketHandlers.class);

    private AuthPacketHandlers() {
    }

    public static void register(PacketRouter router) {
        // Cmd -27: Bắt tay mã hóa & version
        router.register((byte) -27, false, (session, msg) -> {
            session.sendKey();
            DataGame.sendVersionRes((ISession) session);
        });

        // Cmd -111: Dữ liệu phiên bản ảnh
        router.register((byte) -111, false, (session, msg) -> {
            DataGame.sendDataImageVersion(session);
        });

        // Cmd 11: Yêu cầu mob template
        router.register((byte) 11, false, (session, msg) -> {
            byte mobId = msg.reader().readByte();
            DataGame.requestMobTemplate(session, mobId);
        });

        // Cmd -101: Đăng nhập 2 / thông báo tải game
        router.register((byte) -101, false, (session, msg) -> {
            Controller.gI().login2(session, msg);
        });

        // Cmd -87: Cập nhật dữ liệu
        router.register((byte) -87, false, (session, msg) -> {
            DataGame.updateData(session);
        });

        // Cmd -67: Tải icon
        router.register((byte) -67, false, (session, msg) -> {
            int iconId = msg.reader().readInt();
            DataGame.sendIcon(session, iconId);
        });

        // Cmd 66: Tải ảnh theo tên
        router.register((byte) 66, false, (session, msg) -> {
            String imgName = msg.reader().readUTF();
            DataGame.sendImageByName(session, imgName);
        });

        // Cmd -32: Tải template hình nền
        router.register((byte) -32, false, (session, msg) -> {
            int bgId = msg.reader().readShort();
            DataGame.sendItemBGTemplate(session, bgId);
        });

        // Cmd 42: Đăng ký nhanh (tạm đóng)
        router.register((byte) 42, false, (session, msg) -> {
            // Đăng ký tài khoản nhanh (tạm đóng)
        });

        // Cmd 126: Android pack 2 (bỏ qua an toàn)
        router.register((byte) 126, false, (session, msg) -> {
        });

        // Cmd -78: Check move time
        router.register((byte) -78, false, (session, msg) -> {
            try {
                msg.reader().readInt();
            } catch (Exception ignored) {
                log.debug("AuthPacketHandler error reading cmd -78 move time: {}", ignored.getMessage());
            }
        });

        // Cmd -114: Yêu cầu đậu thần từ xa
        router.register((byte) -114, false, (session, msg) -> {
        });

        // Cmd 27: Ping client
        router.register((byte) 27, false, (session, msg) -> {
        });

        // Cmd -28: NotMap subcommands
        router.register((byte) -28, false, (session, msg) -> {
            Controller.gI().messageNotMap(session, msg);
        });

        // Cmd -29: NotLogin subcommands (login / setClientType)
        router.register((byte) -29, false, (session, msg) -> {
            Controller.gI().messageNotLogin(session, msg);
        });

        // Cmd -30: SubCommands
        router.register((byte) -30, false, (session, msg) -> {
            Controller.gI().messageSubCommand(session, msg);
        });
    }
}
