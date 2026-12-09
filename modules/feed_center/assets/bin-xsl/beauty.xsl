<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet version="1.0"
  xmlns:xsl="http://www.w3.org/1999/XSL/Transform">
  <xsl:output method="html" encoding="UTF-8" indent="yes"/>
  <xsl:template match="/rss">
    <html lang="zh-CN">
      <head>
        <meta charset="UTF-8"/>
        <meta name="viewport" content="width=device-width, initial-scale=1"/>
        <title>
          <xsl:value-of select="channel/title"/>
 - RSS</title>
        <style>* {
  box-sizing: border-box;
}

body {
  margin: 0;
  background: #090914;
  color: #f2f1f5;
  font-family: 'Noto Sans SC', 'Helvetica Neue', sans-serif;
  line-height: 1.5;
}

main {
  max-width: 1024px;
  margin: 0 auto;
  padding: 48px 32px 72px;
}

header {
  border-bottom: 1px solid #343441;
  padding-bottom: 28px;
}

.identity {
  align-items: center;
  /* color: #d3a5ff; */
  display: flex;
  font-size: 26px;
  font-weight: 800;
  gap: 10px;
  margin: 0;
}

.identity a {
  background: linear-gradient(90deg, #4f46e5, #e879f9);
  background-clip: text;
  color: transparent;
  text-decoration: none;
}

.identity svg {
  flex: 0 0 25px;
  height: 25px;
  width: 25px;
}

.description {
  color: #d7d5de;
  font-family: Georgia, 'Noto Serif SC', serif;
  font-size: 17px;
  margin: 18px 0 0;
}

.notice {
  color: #9694a4;
  font-size: 14px;
  line-height: 1.65;
  margin: 24px 0 0;
}

.subscribe-links {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 12px;
}

.subscribe-links a {
  border: 1px solid #575566;
  color: #d3a5ff;
  font-size: 13px;
  padding: 5px 10px;
  text-decoration: none;
}

.subscribe-links a:hover {
  background: #d3a5ff;
  border-color: #d3a5ff;
  color: #090914;
}

.items {
  margin-top: 10px;
}

article {
  border-bottom: 1px solid #23232f;
  padding: 0;
}

details {
  padding: 19px 4px;
}

summary {
  cursor: pointer;
  list-style: none;
}

summary::-webkit-details-marker {
  display: none;
}

.item-heading {
  align-items: flex-start;
  display: flex;
  gap: 12px;
}

.item-heading::before {
  border: solid #d3a5ff;
  border-width: 0 2px 2px 0;
  content: '';
  height: 7px;
  margin-top: 8px;
  transform: rotate(-45deg);
  transition: transform 160ms ease;
  width: 7px;
}

details[open] .item-heading::before {
  margin-top: 5px;
  transform: rotate(45deg);
}

h2 {
  color: #f5f3f8;
  font-size: 20px;
  line-height: 1.35;
  letter-spacing: 0;
  margin: 0;
  overflow-wrap: anywhere;
}

time {
  color: #858394;
  display: block;
  font-family: Georgia, serif;
  font-size: 14px;
  margin: 6px 0 0 19px;
}

.summary {
  color: #d7d5de;
  font-family: Georgia, 'Noto Serif SC', serif;
  line-height: 1.7;
  margin: 18px 0 0 19px;
  overflow-wrap: anywhere;
}

p img {
  max-width: 100%;
}

blockquote {
  border-left: 4px solid #637355;
  margin: 0;
  padding-left: 16px;
}

pre code {
  border: 1px solid #637355;
  display: block;
  overflow-x: auto;
  padding: 12px 16px;
}

.read-more {
  color: #d3a5ff;
  display: inline-block;
  font-size: 14px;
  font-weight: 700;
  margin: 16px 0 0 19px;
  text-decoration: none;
}

.read-more:hover {
  text-decoration: underline;
  text-underline-offset: 4px;
}

footer {
  border-top: 1px solid #343441;
  color: #858394;
  font-size: 13px;
  margin-top: 12px;
  padding-top: 20px;
}

@media (max-width: 520px) {
  main {
    padding: 32px 16px 48px;
  }

  .identity {
    font-size: 23px;
  }

  h2 {
    font-size: 18px;
  }
}
</style>
      </head>
      <body>
        <main>
          <header>
            <p class="identity">
              <svg viewBox="0 0 24 24" aria-hidden="true"
                xmlns="http://www.w3.org/2000/svg">
                <circle cx="6.5" cy="17.5" r="2.5" fill="currentColor"/>
                <path d="M4 4.5C12.6 4.5 19.5 11.4 19.5 20" fill="none" stroke="currentColor" stroke-width="3"/>
                <path d="M4 10C9.6 10 14 14.4 14 20" fill="none" stroke="currentColor" stroke-width="3"/>
              </svg>
              <a href="{channel/link}">
                <xsl:value-of select="channel/title"/>
              </a>
            </p>
            <p class="description">
              <xsl:value-of select="channel/description"/>
            </p>
            <p class="notice">这是本站的 RSS 订阅源。将当前地址添加到你常用的阅读器，即可在没有推荐算法干扰的情况下接收更新。</p>
            <div class="subscribe-links">
              <a class="feedly-link" title="Feedly" href="#">Feedly</a>
              <a class="inoreader-link" title="Inoreader" href="#">Inoreader</a>
              <a class="follow-link" title="Follow" href="#">Follow</a>
            </div>
          </header>
          <section class="items">
            <xsl:for-each select="channel/item">
              <article>
                <details>
                  <summary>
                    <div class="item-heading">
                      <h2>
                        <xsl:value-of select="title"/>
                      </h2>
                    </div>
                    <time>
                      <xsl:value-of select="pubDate"/>
                    </time>
                  </summary>
                  <div class="summary">
                    <xsl:value-of select="description" disable-output-escaping="yes"/>
                  </div>
                  <a class="read-more" href="{link}">阅读全文</a>
                </details>
              </article>
            </xsl:for-each>
          </section>
          <footer>RSS Feed</footer>
        </main>
        <script><![CDATA[(function () { const feedUrl = window.location.href; const encodedUrl = encodeURIComponent(feedUrl); document.querySelector('.feedly-link').href = 'https://feedly.com/i/subscription/feed/' + encodedUrl; document.querySelector('.inoreader-link').href = 'https://www.inoreader.com/feed/' + encodedUrl; document.querySelector('.follow-link').href = 'follow://add?url=' + encodedUrl; }());]]></script>
      </body>
    </html>
  </xsl:template>
</xsl:stylesheet>
