package nro.repositories;

import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.Timestamp;
import nro.data.LocalManager;
import nro.data.LocalResultSet;
import nro.models.player.Player;
import nro.repositories.interfaces.IAccountRepository;
import nro.utils.Logger;

/**
 * Repository chuyên trách quản lý dữ liệu bảng `account` trong MySQL.
 * Phục vụ chuẩn hóa kiến trúc dữ liệu theo Repository Pattern.
 * 
 * @author NgocRongBaKhi
 */
public class AccountRepository implements IAccountRepository {

    public record AccountRecord(
            int id,
            boolean isAdmin,
            long lastTimeLogout,
            boolean active,
            int thoiVang,
            int vnd,
            int tongnap,
            long lastTimeLogin,
            long createTime,
            boolean banned
    ) {}

    private static final AccountRepository INSTANCE = new AccountRepository();

    public static AccountRepository gI() {
        return INSTANCE;
    }

    /**
     * Truy vấn thông tin tài khoản theo username & password
     */
    public AccountRecord findByCredentials(String username, String password) {
        LocalResultSet rs = null;
        try {
            String sql = "SELECT id, is_admin, last_time_logout, active, thoi_vang, vnd, tongnap, "
                    + "last_time_login, create_time, ban FROM account WHERE username = ? AND password = ?";
            rs = LocalManager.executeQuery(sql, username, password);
            if (!rs.first()) {
                return null;
            }
            Timestamp logoutTs = rs.getTimestamp("last_time_logout");
            Timestamp loginTs = rs.getTimestamp("last_time_login");
            Timestamp createTs = rs.getTimestamp("create_time");
            return new AccountRecord(
                    rs.getInt("id"),
                    rs.getBoolean("is_admin"),
                    logoutTs != null ? logoutTs.getTime() : 0L,
                    rs.getBoolean("active"),
                    rs.getInt("thoi_vang"),
                    rs.getInt("vnd"),
                    rs.getInt("tongnap"),
                    loginTs != null ? loginTs.getTime() : 0L,
                    createTs != null ? createTs.getTime() : System.currentTimeMillis(),
                    rs.getBoolean("ban")
            );
        } catch (Exception e) {
            Logger.logException(AccountRepository.class, e, "Lỗi findByCredentials username=" + username);
            return null;
        } finally {
            if (rs != null) {
                rs.dispose();
            }
        }
    }

    /**
     * Cập nhật mật khẩu tài khoản
     */
    public boolean updatePassword(int accountId, String username, String newPassword) {
        try {
            int updated = LocalManager.executeUpdate(
                    "UPDATE account SET password = ? WHERE id = ? AND username = ?",
                    newPassword, accountId, username);
            return updated > 0;
        } catch (Exception ex) {
            Logger.logException(AccountRepository.class, ex, "Lỗi update password account id=" + accountId);
            return false;
        }
    }

    /**
     * Cập nhật thời điểm đăng xuất cuối cùng
     */
    public void updateLastTimeLogout(int accountId) {
        try {
            LocalManager.executeUpdate(
                    "UPDATE account SET last_time_logout = ? WHERE id = ?",
                    new Timestamp(System.currentTimeMillis()), accountId);
        } catch (Exception e) {
            Logger.logException(AccountRepository.class, e, "Lỗi update last_time_logout account id=" + accountId);
        }
    }

    /**
     * Cập nhật thời điểm đăng nhập cuối cùng và IP
     */
    public void updateLastTimeLogin(int accountId, String ipAddress) {
        try {
            LocalManager.executeUpdate(
                    "UPDATE account SET last_time_login = ?, ip_address = ? WHERE id = ?",
                    new Timestamp(System.currentTimeMillis()), ipAddress, accountId);
        } catch (Exception e) {
            Logger.logException(AccountRepository.class, e, "Lỗi update last_time_login account id=" + accountId);
        }
    }

    /**
     * Khóa tài khoản
     */
    public void banAccount(int accountId, String username) {
        try {
            LocalManager.executeUpdate(
                    "UPDATE account SET ban = 1 WHERE id = ? AND username = ?",
                    accountId, username);
        } catch (Exception e) {
            Logger.logException(AccountRepository.class, e, "Lỗi ban account id=" + accountId);
        }
    }

    /**
     * Mở khóa tài khoản
     */
    public void unbanAccount(int accountId, String username) {
        try {
            LocalManager.executeUpdate(
                    "UPDATE account SET ban = 0 WHERE id = ? AND username = ?",
                    accountId, username);
        } catch (Exception e) {
            Logger.logException(AccountRepository.class, e, "Lỗi unban account id=" + accountId);
        }
    }

    /**
     * Trừ tiền VNĐ trong tài khoản
     */
    public boolean subVnd(Player player, int num) {
        if (player == null || player.getSession() == null || num <= 0) {
            return false;
        }
        if (player.getSession().vnd < num) {
            return false;
        }
        try (Connection con = LocalManager.getConnection();
             PreparedStatement ps = con.prepareStatement("UPDATE account SET vnd = vnd - ? WHERE id = ? AND vnd >= ?")) {
            ps.setInt(1, num);
            ps.setInt(2, player.getSession().userId);
            ps.setInt(3, num);
            int updated = ps.executeUpdate();
            if (updated > 0) {
                player.getSession().vnd -= num;
                return true;
            }
        } catch (Exception e) {
            Logger.logException(AccountRepository.class, e, "Lỗi trừ vnd player=" + player.name);
        }
        return false;
    }

    /**
     * Kích hoạt mở thành viên
     */
    public boolean buyMembership(Player player, int num) {
        if (player == null || player.getSession() == null || num <= 0) {
            return false;
        }
        if (player.getSession().vnd < num) {
            return false;
        }
        try (Connection con = LocalManager.getConnection();
             PreparedStatement ps = con.prepareStatement("UPDATE account SET vnd = (vnd - ?), active = 1 WHERE id = ? AND vnd >= ?")) {
            ps.setInt(1, num);
            ps.setInt(2, player.getSession().userId);
            ps.setInt(3, num);
            int updated = ps.executeUpdate();
            if (updated > 0) {
                player.getSession().vnd -= num;
                player.getSession().actived = true;
                return true;
            }
        } catch (Exception e) {
            Logger.logException(AccountRepository.class, e, "Lỗi mở thành viên player=" + player.name);
        }
        return false;
    }

    /**
     * Kiểm tra thời điểm đăng xuất so với đăng nhập
     */
    public boolean checkLogout(Connection con, int accountId) {
        if (accountId <= 0) {
            return false;
        }
        long lastTimeLogout = 0;
        long lastTimeLogin = 0;
        try (PreparedStatement ps = con.prepareStatement("SELECT last_time_logout, last_time_login FROM account WHERE id = ? LIMIT 1")) {
            ps.setInt(1, accountId);
            try (ResultSet rs = ps.executeQuery()) {
                if (rs.next()) {
                    Timestamp logoutTs = rs.getTimestamp("last_time_logout");
                    Timestamp loginTs = rs.getTimestamp("last_time_login");
                    lastTimeLogout = logoutTs != null ? logoutTs.getTime() : 0;
                    lastTimeLogin = loginTs != null ? loginTs.getTime() : 0;
                }
            }
        } catch (Exception e) {
            return false;
        }
        return lastTimeLogout > lastTimeLogin;
    }

    @Override
    public boolean checkLogout(int accountId) {
        if (accountId <= 0) {
            return false;
        }
        try (Connection con = LocalManager.getConnection()) {
            return checkLogout(con, accountId);
        } catch (Exception e) {
            Logger.logException(AccountRepository.class, e);
            return false;
        }
    }

    @Override
    public boolean checkLogout(Player player) {
        if (player == null || player.getSession() == null) {
            return false;
        }
        return checkLogout(player.getSession().userId);
    }
}
