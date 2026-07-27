<template>
    <div>
        <header class="hero">
            <img
                v-if="data.heroImage"
                :src="$withBase(data.heroImage)"
                :alt="data.heroAlt || 'hero'"
            >

            <div class="hero-content">
                <h1
                    v-if="data.heroText !== null"
                    id="main-title"
                >
                    {{ data.heroText || plugin.name || $title || 'Hello' }}
                    <Badge
                        :text="plugin.version"
                        type="tip"
                        vertical="top"
                    />
                </h1>

                <p
                    v-if="data.tagline !== null"
                    class="description"
                >
                    {{ data.tagline || plugin.description || $description || 'Welcome to your VuePress site' }}
                </p>

                <p
                    v-if="data.actionText && data.actionLink"
                    class="action"
                >
                    <NavLink
                        class="action-button"
                        :item="actionLink"
                    />
                </p>
            </div>
        </header>

        <main
            class="home"
            :aria-labelledby="data.heroText !== null ? 'main-title' : null"
        >
            <div
                v-if="data.features && data.features.length"
                class="features"
            >
                <div
                    v-for="(feature, index) in data.features"
                    :key="index"
                    class="feature"
                >
                    <img
                        v-if="feature.image"
                        :src="$withBase(feature.image)"
                        class="feature-image"
                    >

                    <h2>
                        {{ feature.title }}

                        <Badge
                            v-for="badge in feature.badges"
                            :text="badge.text"
                            :type="badge.type || 'tip'"
                            :vertical="badge.vertical || 'top'"
                        />
                    </h2>

                    <p>{{ feature.details }}</p>
                </div>
            </div>

            <Content class="theme-default-content custom" />

            <div
                v-if="data.footer"
                class="footer"
            >
                {{ data.footer }}
            </div>
        </main>
    </div>
</template>

<script>
import NavLink from '@theme/components/NavLink.vue';
import composerJson from '../../../../../composer.json';

export default {
    name: 'Home',

    components: { NavLink },

    computed: {
        data() {
            return this.$page.frontmatter;
        },

        actionLink() {
            return {
                link: this.data.actionLink,
                text: this.data.actionText
            };
        },

        plugin() {
            const lang = this.$lang;

            return (() => {
                const name = composerJson.extra['shopware-plugin-class'].substring(
                    composerJson.extra['shopware-plugin-class'].lastIndexOf('\\') + 1
                );

                const { extra, version } = composerJson;
                const description        = extra.description[lang];

                return {
                    name,
                    description,
                    version,
                };
            })();
        },
    },
};
</script>
