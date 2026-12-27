# NOTICE

`kntnt/html-to-markdown` is a faithful PHP port of the Go library [`JohannesKaufmann/html-to-markdown`](https://github.com/JohannesKaufmann/html-to-markdown) (version 2).

This product includes software developed by Johannes Kaufmann and contributors. The PHP port was written by Thomas Barregren / Kntnt.

## Upstream pin

This release ports upstream **v2.5.3** (commit `9bb19d5ea52ee34ec6c3d954b9e7ec9943c2d03b`). Re-syncing with upstream means bumping this pin and re-porting any changed golden fixtures.

## Lineage and copyright

The library carries a layered lineage. Each layer is preserved under the MIT License, except the URL handling, which is under the BSD 3-Clause License.

The **converter core** and the **`base`, `commonmark`, `strikethrough`, and `table` plugins** are ported from `JohannesKaufmann/html-to-markdown` (v2).

> MIT License — Copyright (c) 2018 Johannes Kaufmann

The **whitespace-collapsing code** (`src/Collapse/`) has a longer ancestry. Johannes Kaufmann ported it from JavaScript to Go; it was in turn adapted from the [Turndown](https://github.com/mixmark-io/turndown) library by Dom Christie, which itself adapted the [collapse-whitespace](https://github.com/wooorm/collapse-white-space) library by Luc Thevenard. This PHP port continues that chain.

> MIT License — Copyright (c) 2017 Dom Christie
> MIT License — Copyright (c) 2014 Luc Thevenard
> MIT License — Copyright (c) 2018 Johannes Kaufmann

The logic that handles **whitespace around bold/italic delimiters** (`SurroundingSpaces` in `src/Internal/TextUtils/`) was initially developed in the [anyproto fork](https://github.com/anyproto/html-to-markdown) by Roman Khafizianov and Mikhail, then merged upstream by Johannes Kaufmann.

> MIT License — Copyright (c) 2018 Johannes Kaufmann
> MIT License — Copyright (c) 2020 Roman Khafizianov
> MIT License — Copyright (c) 2023 Mikhail

The **URL handling** (`src/Internal/NetUrl/`) is ported from the `net/url` package in [Go](https://github.com/golang/go)'s standard library, under this license:

> Copyright 2009 The Go Authors.
>
> Redistribution and use in source and binary forms, with or without
> modification, are permitted provided that the following conditions are
> met:
>
>    * Redistributions of source code must retain the above copyright
> notice, this list of conditions and the following disclaimer.
>    * Redistributions in binary form must reproduce the above
> copyright notice, this list of conditions and the following disclaimer
> in the documentation and/or other materials provided with the
> distribution.
>    * Neither the name of Google LLC nor the names of its
> contributors may be used to endorse or promote products derived from
> this software without specific prior written permission.
>
> THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS
> "AS IS" AND ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT
> LIMITED TO, THE IMPLIED WARRANTIES OF MERCHANTABILITY AND FITNESS FOR
> A PARTICULAR PURPOSE ARE DISCLAIMED. IN NO EVENT SHALL THE COPYRIGHT
> OWNER OR CONTRIBUTORS BE LIABLE FOR ANY DIRECT, INDIRECT, INCIDENTAL,
> SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES (INCLUDING, BUT NOT
> LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR SERVICES; LOSS OF USE,
> DATA, OR PROFITS; OR BUSINESS INTERRUPTION) HOWEVER CAUSED AND ON ANY
> THEORY OF LIABILITY, WHETHER IN CONTRACT, STRICT LIABILITY, OR TORT
> (INCLUDING NEGLIGENCE OR OTHERWISE) ARISING IN ANY WAY OUT OF THE USE
> OF THIS SOFTWARE, EVEN IF ADVISED OF THE POSSIBILITY OF SUCH DAMAGE.

The **PHP port** as a whole:

> MIT License — Copyright (c) 2026 Thomas Barregren / Kntnt

The full license text is in [`LICENSE`](LICENSE).

## What was deliberately not ported

The upstream CLI, the hosted REST API and demo, the `doublestar` and `termenv` dependencies, and task-list (checkbox) handling are out of scope. Every upstream runtime dependency is replaced by a PHP built-in, so this package has **zero runtime dependencies** beyond `ext-dom` and `ext-mbstring`. See [`docs/architecture.md`](docs/architecture.md) for the full Go→PHP module map and the parser-difference deviations.
