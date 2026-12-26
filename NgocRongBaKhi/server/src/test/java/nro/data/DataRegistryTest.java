package nro.data;

import nro.data.model.ItemOptionTemplate;
import nro.data.model.ItemTemplate;
import nro.data.model.ItemTemplateOption;
import nro.data.model.MapMobSpawn;
import nro.data.model.MapNpcSpawn;
import nro.data.model.MapTemplate;
import nro.data.model.MapWaypoint;
import nro.data.model.MobTemplate;
import nro.data.model.NpcTemplate;
import org.junit.jupiter.api.Test;

import java.util.List;

import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.junit.jupiter.api.Assertions.assertThrows;
import static org.junit.jupiter.api.Assertions.assertTrue;

class DataRegistryTest {

    @Test
    void attachesItemOptionsAndMapEntitiesAndEnforcesImmutability() {
        ItemOptionTemplate optDef = new ItemOptionTemplate(47, "Giáp +#", 0);
        ItemTemplate rawItem = new ItemTemplate(
                0, 0, 0, "Áo vải 3 lỗ", "Áo cơ bản", 1, 100, 0, false, -1, -1, -1, List.of()
        );
        ItemTemplateOption itemOpt1 = new ItemTemplateOption(1, 0, 47, 5);
        ItemTemplateOption itemOpt2 = new ItemTemplateOption(2, 0, 0, 10);

        MapTemplate rawMap = new MapTemplate(
                0, "Làng Aru", 5, 15, 0, 0, 1, 1, 1, 3, true, null, List.of(), List.of(), List.of()
        );
        MapWaypoint wp2 = new MapWaypoint(2, 0, "Đồi Hoa Cúc", 10, 20, 30, 40, true, false, 1, 50, 60, true, null, 2);
        MapWaypoint wp1 = new MapWaypoint(1, 0, "Nhà Gôhan", 0, 0, 10, 10, false, true, 21, 100, 100, true, null, 1);
        MapMobSpawn mobSpawn = new MapMobSpawn(10, 0, 1, 1, 100L, null, 0, 0, "normal", null, 200, 300, null, true, 1);
        MapNpcSpawn npcSpawn = new MapNpcSpawn(20, 0, 0, 120, 240, true, null, 1);

        MobTemplate mobTpl = new MobTemplate(1, 0, "Khủng long", 20, 0, 2);
        NpcTemplate npcTpl = new NpcTemplate(0, "Ông Gôhan", 1, 2, 3, 1, 10, null, "character", "global", null, null);

        DataSnapshot snapshot = DataSnapshot.assemble(
                List.of(), List.of(), List.of(), List.of(), List.of(), List.of(),
                List.of(), List.of(), List.of(), List.of(), List.of(), List.of(), List.of(),
                List.of(optDef),
                List.of(rawItem),
                List.of(itemOpt1, itemOpt2),
                List.of(rawMap),
                List.of(wp2, wp1),
                List.of(mobSpawn),
                List.of(npcSpawn),
                List.of(mobTpl),
                List.of(npcTpl)
        );

        DataRegistry registry = new DataRegistry(snapshot);

        // Lookup by ID
        assertTrue(registry.findItemOption(47).isPresent());
        assertTrue(registry.findMob(1).isPresent());
        assertTrue(registry.findNpc(0).isPresent());
        assertTrue(registry.findItem(99999).isEmpty());

        // ItemTemplate defaultOptions attached
        ItemTemplate loadedItem = registry.findItem(0).orElseThrow();
        assertEquals(2, loadedItem.defaultOptions().size());
        assertEquals(47, loadedItem.defaultOptions().get(0).optionId());
        assertEquals(5, loadedItem.defaultOptions().get(0).param());

        // MapTemplate waypoints (sorted by sortOrder), mobs, npcs attached
        MapTemplate loadedMap = registry.findMap(0).orElseThrow();
        assertEquals(2, loadedMap.waypoints().size());
        assertEquals("Nhà Gôhan", loadedMap.waypoints().get(0).name());
        assertEquals("Đồi Hoa Cúc", loadedMap.waypoints().get(1).name());
        assertEquals(1, loadedMap.mobs().size());
        assertEquals(1, loadedMap.mobs().get(0).mobId());
        assertEquals(1, loadedMap.npcs().size());
        assertEquals(0, loadedMap.npcs().get(0).npcId());

        // Collections must be unmodifiable
        assertThrows(UnsupportedOperationException.class, () -> registry.items().clear());
        assertThrows(UnsupportedOperationException.class, () -> registry.maps().clear());
        assertThrows(UnsupportedOperationException.class, () -> loadedItem.defaultOptions().add(itemOpt1));
        assertThrows(UnsupportedOperationException.class, () -> loadedMap.waypoints().add(wp1));
        assertThrows(UnsupportedOperationException.class, () -> loadedMap.mobs().clear());
        assertThrows(UnsupportedOperationException.class, () -> loadedMap.npcs().clear());
    }
}
