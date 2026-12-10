package nro.repositories.interfaces;

import java.sql.Connection;

/**
 * Interface chuẩn cho AccountRepository (thuần tầng Persistence, không phụ thuộc Player/Session).
 */
public interface IAccountRepository {
    boolean subVnd(int accountId, int amount);
    boolean buyMembership(int accountId, int amount);
    boolean checkLogout(Connection con, int accountId);
    boolean checkLogout(int accountId);
}