package nro.protocol.router;

import nro.network.Message;
import nro.network.MySession;

/**
 * Interface chuẩn cho từng bộ xử lý gói tin mạng (Packet Handler).
 * Mỗi nhóm mã lệnh (cmd) sẽ là một lớp thực thi độc lập, thay thế cho các nhánh case trong Controller.java.
 * 
 * @author By Antigravity (Modular Monolith Blueprint - Phase 0)
 */
public interface PacketHandler {

    /**
     * Mã lệnh mạng (command byte) tương ứng
     */
    byte commandId();

    /**
     * Cờ đánh dấu gói tin có bắt buộc phải có đối tượng Player trước khi xử lý hay không
     */
    default boolean requiresPlayer() {
        return true;
    }

    /**
     * Xử lý gói tin nhận từ Client.
     * Bảo toàn 100% thứ tự đọc nhị phân (readByte/readShort/readInt/readUTF).
     */
    void handle(MySession session, Message msg) throws Exception;
}
