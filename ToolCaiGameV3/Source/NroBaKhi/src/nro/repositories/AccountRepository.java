package nro.repositories;

import java.nio.charset.StandardCharsets;
import java.security.MessageDigest;
import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.Timestamp;
import java.util.HexFormat;
import javax.crypto.SecretKeyFactory;
import javax.crypto.spec.PBEKeySpec;
import nro.data.LocalManager;
import nro.data.LocalResultSet;
import nro.models.player.Player;
import nro.repositories.interfaces.IAccountRepository;
import nro.server.Manager;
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
            boolean banned,
            int serverLogin,
            String pinHash,
            boolean pinUnlocked
    ) {}

    private static final AccountRepository INSTANCE = new AccountRepository();

    public static AccountRepository gI() {
        return INSTANCE;
    }

    private static final String PBKDF2_PREFIX = "pbkdf2$";

    /**
     * Truy vấn thông tin tài khoản theo username và xác thực mật khẩu (hỗ trợ PBKDF2 & plaintext cũ).
     */
    public boolean verifyPin(String rawPin, String storedPinHash) {
        if (rawPin == null || storedPinHash == null || storedPinHash.isEmpty()) {
            return false;
        }
        return verifyPassword(rawPin, storedPinHash);
    }

    public void updatePinUnlocked(int accountId, boolean unlocked) {
        try {
            LocalManager.executeCommonUpdate(
                    "UPDATE account SET pin_unlocked = ? WHERE id = ?",
                    unlocked ? 1 : 0,
                    accountId
            );
        } catch (Exception e) {
            Logger.logException(AccountRepository.class, e);
        }
    }

    public AccountRecord findByCredentials(String username, String password) {
        LocalResultSet rs = null;
        try {
            String sql = "SELECT id, password, is_admin, last_time_logout, active, hong_ngoc, vnd, tongnap, "
                    + "last_time_login, create_time, ban, server_login, pin, pin_unlocked FROM account WHERE username = ? LIMIT 1";
            rs = LocalManager.executeCommonQuery(sql, username);
            if (!rs.first()) {
                return null;
            }
            String storedPassword = rs.getString("password");
            if (!verifyPassword(password, storedPassword)) {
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
                    rs.getInt("hong_ngoc"),
                    rs.getInt("vnd"),
                    rs.getInt("tongnap"),
                    loginTs != null ? loginTs.getTime() : 0L,
                    createTs != null ? createTs.getTime() : System.currentTimeMillis(),
                    rs.getBoolean("ban"),
                    rs.getInt("server_login"),
                    rs.getString("pin"),
                    rs.getBoolean("pin_unlocked")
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

    private static boolean verifyPassword(String inputPassword, String storedPassword) {
        if (inputPassword == null || storedPassword == null) {
            return false;
        }
        if (storedPassword.startsWith(PBKDF2_PREFIX)) {
            String[] parts = storedPassword.split("\\$");
            if (parts.length != 4) {
                return false;
            }
            try {
                int iterations = Integer.parseInt(parts[1]);
                byte[] saltBytes = parts[2].getBytes(StandardCharsets.UTF_8);
                byte[] expectedHash = HexFormat.of().parseHex(parts[3]);
                PBEKeySpec spec = new PBEKeySpec(inputPassword.toCharArray(), saltBytes, iterations, expectedHash.length * 8);
                SecretKeyFactory skf = SecretKeyFactory.getInstance("PBKDF2WithHmacSHA256");
                byte[] computedHash = skf.generateSecret(spec).getEncoded();
                return MessageDigest.isEqual(expectedHash, computedHash);
            } catch (Exception e) {
                Logger.logException(AccountRepository.class, e, "Lỗi xác thực PBKDF2");
                return false;
            }
        }
        return MessageDigest.isEqual(
                storedPassword.getBytes(StandardCharsets.UTF_8),
                inputPassword.getBytes(StandardCharsets.UTF_8)
        );
    }

    /**
     * Cập nhật mật khẩu tài khoản
     */
    public boolean updatePassword(int accountId, String username, String newPassword) {
        try {
            int updated = LocalManager.executeCommonUpdate(
                    "UPDATE account SET password = ? WHERE id = ? AND username = ?",
                    newPassword, accountId, username);
            return updated > 0;
        } catch (Exception ex) {
            Logger.logException(AccountRepository.class, ex, "Lỗi update password account id=" + accountId);
            return false;
        }
    }

    /**
     * Cập nhật thời điểm đăng xuất cuối cùng và giải phóng server_login.
     */
    public void updateLastTimeLogout(int accountId) {
        try {
            LocalManager.executeCommonUpdate(
                    "UPDATE account SET last_time_logout = ?, server_login = -1, pin_unlocked = 0 WHERE id = ?",
                    new Timestamp(System.currentTimeMillis()), accountId);
        } catch (Exception e) {
            Logger.logException(AccountRepository.class, e, "Lỗi update last_time_logout account id=" + accountId);
        }
    }

    /**
     * Cập nhật thời điểm đăng nhập cuối cùng, IP và server đang online.
     */
    public void updateLastTimeLogin(int accountId, String ipAddress) {
        try {
            LocalManager.executeCommonUpdate(
                    "UPDATE account SET last_time_login = ?, ip_address = ?, server_login = ? WHERE id = ?",
                    new Timestamp(System.currentTimeMillis()), ipAddress, (int) Manager.SERVER, accountId);
        } catch (Exception e) {
            Logger.logException(AccountRepository.class, e, "Lỗi update last_time_login account id=" + accountId);
        }
    }

    /**
     * Giải phóng các phiên bị kẹt server_login của server hiện tại khi khởi động lại.
     */
    public void resetServerLoginOnBoot(int serverId) {
        try {
            LocalManager.executeCommonUpdate(
                    "UPDATE account SET server_login = -1 WHERE server_login = ?",
                    serverId);
        } catch (Exception e) {
            Logger.logException(AccountRepository.class, e, "Lỗi resetServerLoginOnBoot serverId=" + serverId);
        }
    }

    /**
     * Khóa tài khoản
     */
    public void banAccount(int accountId, String username) {
        try {
            LocalManager.executeCommonUpdate(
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
            LocalManager.executeCommonUpdate(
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
        try (Connection con = LocalManager.getCommonConnection();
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
        try (Connection con = LocalManager.getCommonConnection();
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
        try (Connection con = LocalManager.getCommonConnection()) {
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

    public boolean adjustVnd(int accountId, int delta) {
        if (accountId <= 0 || delta == 0) {
            return false;
        }
        try (Connection con = LocalManager.getCommonConnection()) {
            boolean autoCommit = con.getAutoCommit();
            con.setAutoCommit(false);
            try {
                int currentVnd;
                try (PreparedStatement ps = con.prepareStatement("SELECT vnd FROM account WHERE id = ? LIMIT 1 FOR UPDATE")) {
                    ps.setInt(1, accountId);
                    try (ResultSet rs = ps.executeQuery()) {
                        if (!rs.next()) {
                            con.rollback();
                            return false;
                        }
                        currentVnd = rs.getInt("vnd");
                    }
                }
                int nextVnd = currentVnd + delta;
                if (nextVnd < 0) {
                    con.rollback();
                    return false;
                }
                try (PreparedStatement ups = con.prepareStatement("UPDATE account SET vnd = ? WHERE id = ?")) {
                    ups.setInt(1, nextVnd);
                    ups.setInt(2, accountId);
                    int updated = ups.executeUpdate();
                    con.commit();
                    return updated > 0;
                }
            } catch (Exception ex) {
                con.rollback();
                Logger.logException(AccountRepository.class, ex, "Loi adjustVnd accountId=" + accountId);
                return false;
            } finally {
                con.setAutoCommit(autoCommit);
            }
        } catch (Exception e) {
            Logger.logException(AccountRepository.class, e, "Loi ket noi adjustVnd");
            return false;
        }
    }

    public boolean updateActiveStatus(int accountId, int active) {
        if (accountId <= 0) {
            return false;
        }
        int normalized = active == 1 ? 1 : 0;
        try (Connection con = LocalManager.getCommonConnection();
             PreparedStatement ps = con.prepareStatement("UPDATE account SET active = ? WHERE id = ?")) {
            ps.setInt(1, normalized);
            ps.setInt(2, accountId);
            return ps.executeUpdate() > 0;
        } catch (Exception e) {
            Logger.logException(AccountRepository.class, e, "Loi updateActiveStatus accountId=" + accountId);
            return false;
        }
    }
}
