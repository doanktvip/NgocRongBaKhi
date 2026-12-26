package nro.data.model;

import java.util.List;

public record ItemTemplate(
        int id,
        int type,
        int gender,
        String name,
        String description,
        int level,
        int iconId,
        int part,
        boolean upToUp,
        int head,
        int body,
        int leg,
        List<ItemTemplateOption> defaultOptions
) {
    public ItemTemplate {
        defaultOptions = defaultOptions != null ? List.copyOf(defaultOptions) : List.of();
    }
}
