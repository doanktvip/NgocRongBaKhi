package nro.repositories;

import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import nro.data.LocalManager;
import nro.repositories.interfaces.IServerRepository;
import nro.utils.Logger;

/**
 * Repository đọc cấu hình máy chủ từ bảng `servers` (nrobakhi_common) theo server.sv.
 */
public class ServerRepository implements IServerRepository {

    private static final ServerRepository INSTANCE = new ServerRepository();

    public static ServerRepository gI() {
        return INSTANCE;
    }

    public static final class ServerInfo {
        public final int id;
        public final String name;
        public final String ip;
        public final int port;
        public final String adminApiHost;
        public final int adminApiPort;
        public final int expRate;
        public final int maxPlayer;
        public final boolean active;
        public final boolean maintenance;

        public ServerInfo(
                int id,
                String name,
                String ip,
                int port,
                String adminApiHost,
                int adminApiPort,
                int expRate,
                int maxPlayer,
                boolean active,
                boolean maintenance) {
            this.id = id;
            this.name = name;
            this.ip = ip;
            this.port = port;
            this.adminApiHost = adminApiHost;
            this.adminApiPort = adminApiPort;
            this.expRate = expRate;
            this.maxPlayer = maxPlayer;
            this.active = active;
            this.maintenance = maintenance;
        }
    }

    @Override
    public ServerInfo findById(int serverId) {
        String sql = "SELECT id, name, ip, port, admin_api_host, admin_api_port, exp_rate, max_player, is_active, is_maintenance "
                + "FROM servers WHERE id = ? LIMIT 1";
        try (Connection con = LocalManager.getCommonConnection();
             PreparedStatement ps = con.prepareStatement(sql)) {
            ps.setInt(1, serverId);
            try (ResultSet rs = ps.executeQuery()) {
                if (rs.next()) {
                    return new ServerInfo(
                            rs.getInt("id"),
                            rs.getString("name"),
                            rs.getString("ip"),
                            rs.getInt("port"),
                            rs.getString("admin_api_host"),
                            rs.getInt("admin_api_port"),
                            rs.getInt("exp_rate"),
                            rs.getInt("max_player"),
                            rs.getBoolean("is_active"),
                            rs.getBoolean("is_maintenance")
                    );
                }
            }
        } catch (Exception e) {
            Logger.logException(ServerRepository.class, e, "Loi doc cau hinh server id=" + serverId);
        }
        return null;
    }
}
