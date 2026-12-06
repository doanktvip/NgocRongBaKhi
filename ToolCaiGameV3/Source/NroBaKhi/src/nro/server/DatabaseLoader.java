package nro.server;

import java.io.DataOutputStream;
import java.io.FileOutputStream;
import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.util.ArrayList;
import java.util.List;
import nro.data.LocalManager;
import nro.models.player.system.Template.Part;
import nro.models.player.system.Template.PartDetail;
import nro.repositories.ClanRepository;
import nro.repositories.ConsignShopRepository;
import nro.repositories.EventRepository;
import nro.repositories.GiftCodeRepository;
import nro.repositories.ItemRepository;
import nro.repositories.MapRepository;
import nro.repositories.ShopRepository;
import nro.repositories.SkillAndClassRepository;
import nro.repositories.TaskRepository;
import nro.server.managers.GiftCodeManager;
import nro.utils.Logger;
import org.json.simple.JSONArray;
import org.json.simple.JSONValue;
import org.slf4j.LoggerFactory;

/**
 * Điều phối tập trung quy trình nạp toàn bộ dữ liệu CSDL khi khởi động Server
 * và các tác vụ đồng bộ nhị phân (loadPart).
 * Tách biệt hoàn toàn tầng lưu trữ SQL khỏi Server Lifecycle (Manager).
 */
public final class DatabaseLoader {

    private static final org.slf4j.Logger log = LoggerFactory.getLogger(DatabaseLoader.class);
    private static final DatabaseLoader INSTANCE = new DatabaseLoader();

    private DatabaseLoader() {
    }

    public static DatabaseLoader gI() {
        return INSTANCE;
    }

    /**
     * Nạp toàn bộ dữ liệu khởi động của server từ MySQL.
     */
    public void loadDatabase() {
        long st = System.currentTimeMillis();
        try (Connection commonCon = LocalManager.getCommonConnection();
             Connection serverCon = LocalManager.getConnection()) {
            // 1. Nạp kỹ năng, lớp nhân vật & hệ thống (DB chung)
            SkillAndClassRepository.gI().loadAll(commonCon);

            // 2. Nạp bang hội (DB riêng Server)
            ClanRepository.gI().loadAll(serverCon);

            // 3. Nạp nhiệm vụ & danh hiệu (DB chung)
            TaskRepository.gI().loadAll(commonCon);

            // 4. Nạp kho vật phẩm & trang bị (DB chung)
            ItemRepository.gI().loadAll(commonCon);

            // 5. Nạp shop NPC (DB chung) & ký gửi (DB riêng Server)
            ShopRepository.gI().loadShops(commonCon);
            Logger.success(Logger.RED + "Successfully loaded shop (" + ShopRepository.SHOPS.size() + ")\n");
            ConsignShopRepository.gI().loadConsignItems(serverCon);

            // 6. Nạp bản đồ, quái vật, NPC (DB chung)
            MapRepository.gI().loadAll(commonCon);
            Manager.MAP_TEMPLATES = MapRepository.MAP_TEMPLATES;

            // 7. Nạp mã quà tặng giftcode & sự kiện (DB chung)
            int giftCount = GiftCodeManager.gI().reload();
            Logger.success(Logger.RED + "Successfully loaded giftcode (" + giftCount + ")\n");
            EventRepository.gI().reloadFromDatabase(commonCon);

            // 8. Khởi tạo danh sách BXH Top an toàn
            Manager.initRankings();

            Logger.log(Logger.PURPLE, "Total database loading time: " + (System.currentTimeMillis() - st) + " (ms)\n");
        } catch (Exception e) {
            log.error("Loi nghiem trong khi nap co so du lieu Server", e);
            System.exit(0);
        }
    }

    /**
     * Nạp dữ liệu bảng part và xuất ra file nhị phân data/update_data/part.
     */
    public void loadPart() {
        JSONValue jv = new JSONValue();
        try (Connection con = LocalManager.getCommonConnection();
             PreparedStatement ps = con.prepareStatement("select * from part order by id");
             ResultSet rs = ps.executeQuery()) {
            List<Part> parts = new ArrayList<>();
            while (rs.next()) {
                Part part = new Part();
                part.id = rs.getShort("id");
                part.type = rs.getByte("type");
                String dataStr = rs.getString("data");
                if (dataStr != null) {
                    JSONArray dataArray = (JSONArray) jv.parse(dataStr.replaceAll("\\\"", ""));
                    if (dataArray != null) {
                        for (int j = 0; j < dataArray.size(); j++) {
                            JSONArray pd = (JSONArray) jv.parse(String.valueOf(dataArray.get(j)));
                            if (pd != null) {
                                part.partDetails.add(new PartDetail(
                                        Short.parseShort(String.valueOf(pd.get(0))),
                                        Byte.parseByte(String.valueOf(pd.get(1))),
                                        Byte.parseByte(String.valueOf(pd.get(2)))
                                ));
                                pd.clear();
                            }
                        }
                        dataArray.clear();
                    }
                }
                parts.add(part);
            }
            try (DataOutputStream dos = new DataOutputStream(new FileOutputStream("data/update_data/part"))) {
                dos.writeShort(parts.size());
                for (Part part : parts) {
                    dos.writeByte(part.type);
                    for (PartDetail partDetail : part.partDetails) {
                        dos.writeShort(partDetail.iconId);
                        dos.writeByte(partDetail.dx);
                        dos.writeByte(partDetail.dy);
                    }
                }
                dos.flush();
            }
        } catch (Exception e) {
            log.error("Loi khi thuc thi loadPart", e);
        }
    }
}
