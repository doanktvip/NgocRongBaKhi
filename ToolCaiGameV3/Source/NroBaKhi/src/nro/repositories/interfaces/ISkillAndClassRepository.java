package nro.repositories.interfaces;

import java.sql.Connection;

/**
 * Interface chuẩn cho SkillAndClassRepository
 */
public interface ISkillAndClassRepository {
    void loadAll(Connection con) throws Exception;
    void loadParts(Connection con) throws Exception;
    void loadSkillTemplates(Connection con) throws Exception;
    void loadIntrinsics(Connection con) throws Exception;
}
